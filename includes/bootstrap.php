<?php
declare(strict_types=1);

date_default_timezone_set('UTC');   // everything is stored in UTC
require_once __DIR__ . '/../db.php';

$isLocal = (app_config()['env'] ?? 'local') === 'local';
ini_set('display_errors', $isLocal ? '1' : '0');
error_reporting(E_ALL);

require_once __DIR__ . '/money.php';
require_once __DIR__ . '/public_urls.php';

/* ---------- database helpers ---------- */
function db(): PDO { return Database::getInstance()->getConnection(); }
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function insert(string $table, array $data): int
{
    $cols = implode(',', array_keys($data));
    $marks = implode(',', array_fill(0, count($data), '?'));
    q("INSERT INTO $table ($cols) VALUES ($marks)", array_values($data));
    return (int)db()->lastInsertId();
}
function now_utc(): string { return gmdate('Y-m-d H:i:s'); }

/* ---------- session and output ---------- */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') return;
    session_name('bookie_sid');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => parse_url(app_config()['base_url'], PHP_URL_PATH) ?: '/',
        'secure' => str_starts_with(app_config()['base_url'], 'https'), 'httponly' => true, 'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
    // 2 hour idle timeout
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path))); exit; }
function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- input ---------- */
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k, string $default = ''): string { $v = $_POST[$k] ?? $default; return is_string($v) ? trim($v) : $default; }
function get(string $k, string $default = ''): string { $v = $_GET[$k] ?? $default; return is_string($v) ? trim($v) : $default; }
function post_list(string $k): array { $v = $_POST[$k] ?? []; return is_array($v) ? $v : []; }
function valid_email(string $s): bool { return (bool)filter_var($s, FILTER_VALIDATE_EMAIL) && strlen($s) <= 190; }
function valid_timezone(string $tz): bool { return in_array($tz, timezone_identifiers_list(), true); }
function slugify(string $s): string
{
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
    return substr($s ?: 'item', 0, 70);
}
/** Returns a slug not yet used in $table for this tenant (tenants table has no tenant scope). */
function unique_slug(string $table, string $name, ?int $tenantId = null, int $ignoreId = 0): string
{
    $base = slugify($name);
    for ($i = 1; ; $i++) {
        $slug = $i === 1 ? $base : "$base-$i";
        $sql = "SELECT 1 FROM $table WHERE slug = ? AND id <> ?" . ($tenantId ? ' AND tenant_id = ?' : '');
        if (!val($sql, $tenantId ? [$slug, $ignoreId, $tenantId] : [$slug, $ignoreId])) return $slug;
    }
}

/* ---------- CSRF ---------- */
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void
{
    if (!is_post()) return;
    if (!hash_equals($_SESSION['csrf'] ?? '', post('_csrf'))) {
        http_response_code(403);
        exit('This form expired. Go back, refresh the page and try again.');
    }
}

/* ---------- logging and rate limiting ---------- */
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? 'cli'; }
function log_event(string $message, string $level = 'info', ?int $tenantId = null, ?int $userId = null): void
{
    insert('system_logs', [
        'tenant_id' => $tenantId ?? ($_SESSION['tenant_id'] ?? null), 'user_id' => $userId ?? ($_SESSION['user_id'] ?? null),
        'level' => $level, 'message' => mb_substr($message, 0, 400), 'ip' => client_ip(), 'created_at' => now_utc(),
    ]);
}
/** True while the caller is under $max hits in the last $seconds; records the hit. */
function rate_limit(string $bucket, int $max, int $seconds): bool
{
    $since = gmdate('Y-m-d H:i:s', time() - $seconds);
    if ((int)val('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND created_at > ?', [$bucket, $since]) >= $max) return false;
    insert('rate_limits', ['bucket' => $bucket, 'created_at' => now_utc()]);
    return true;
}
/** Development conveniences (showing emailed links on screen) only for a real localhost visit. */
function is_local_visit(): bool
{
    $host = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];
    return (app_config()['env'] ?? '') === 'local'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && in_array($host, ['localhost', '127.0.0.1'], true)
        && empty($_SERVER['HTTP_X_FORWARDED_FOR']);
}

/* ---------- secrets at rest ---------- */
function encrypt_secret(string $plain): string
{
    if ($plain === '') return '';
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', hex2bin(app_config()['app_key']), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}
function decrypt_secret(?string $blob): string
{
    if (!$blob) return '';
    $raw = base64_decode($blob);
    $out = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', hex2bin(app_config()['app_key']), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $out === false ? '' : $out;
}

/* ---------- image upload: re-encoded so nothing but pixels is kept ---------- */
/** Cuts away the empty (see-through, or white) margin around a picture. */
function trim_border(GdImage $img): GdImage
{
    if (max(imagesx($img), imagesy($img)) > 1200) $img = imagescale($img, (int)(imagesx($img) * 1200 / max(imagesx($img), imagesy($img))));
    $w = imagesx($img);
    $h = imagesy($img);
    $corner = imagecolorat($img, 0, 0);
    $white = ($corner >> 24) < 20 && min(($corner >> 16) & 255, ($corner >> 8) & 255, $corner & 255) > 245;
    [$left, $top, $right, $bottom] = [$w, $h, -1, -1];
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $p = imagecolorat($img, $x, $y);
            if (($p >> 24) > 115 || ($white && min(($p >> 16) & 255, ($p >> 8) & 255, $p & 255) > 245)) continue;
            $left = min($left, $x); $right = max($right, $x);
            $top = min($top, $y); $bottom = max($bottom, $y);
        }
    }
    if ($right - $left < 16 || $bottom - $top < 16) return $img;
    $cut = imagecrop($img, ['x' => $left, 'y' => $top, 'width' => $right - $left + 1, 'height' => $bottom - $top + 1]);
    return $cut ?: $img;
}
function save_image(string $field, int $maxBytes = 2097152, ?array $file = null, int $maxSide = 1600, bool $trim = false): ?string
{
    $f = $file ?? $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > $maxBytes) throw new RuntimeException('Image must be under ' . round($maxBytes / 1048576) . 'MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $size = isset($types[$mime]) ? getimagesize($f['tmp_name']) : false;
    if (!$size || $size[0] * $size[1] > 30000000) throw new RuntimeException('Use a JPG, PNG or WebP image.');
    $img = imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$img) throw new RuntimeException('That image could not be read.');
    imagepalettetotruecolor($img);
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $turn = [3 => 180, 6 => -90, 8 => 90][(int)(@exif_read_data($f['tmp_name'])['Orientation'] ?? 0)] ?? 0;
        if ($turn) $img = imagerotate($img, $turn, 0);
    }
    if ($trim) $img = trim_border($img);   // a clear or white border around a logo would make it look small
    $w = imagesx($img);
    $h = imagesy($img);
    if (max($w, $h) > $maxSide) {
        $s = $maxSide / max($w, $h);
        $small = imagecreatetruecolor(max(1, (int)($w * $s)), max(1, (int)($h * $s)));
        imagealphablending($small, false);
        imagecopyresampled($small, $img, 0, 0, 0, 0, imagesx($small), imagesy($small), $w, $h);
        $img = $small;
    }
    imagesavealpha($img, true);
    $name = bin2hex(random_bytes(12)) . '.' . $types[$mime];
    $dest = __DIR__ . '/../uploads/' . $name;
    match ($types[$mime]) { 'jpg' => imagejpeg($img, $dest, 85), 'png' => imagepng($img, $dest), 'webp' => imagewebp($img, $dest, 85) };
    return 'uploads/' . $name;
}

require_once __DIR__ . '/subscription.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/accounts.php';

// a business address only serves that business's website and booking; everything else lives on the main site
if (PHP_SAPI !== 'cli' && tenant_host_slug() !== null) {
    $script = str_replace('\\', '/', substr((string)realpath($_SERVER['SCRIPT_FILENAME'] ?? ''), strlen(dirname(__DIR__)) + 1));
    if (!preg_match('~^(booking/|api/|index\.php$|gate\.php$)~', $script)) {
        $folder = base_parts()[2];
        $wanted = (string)($_SERVER['REQUEST_URI'] ?? '');
        header('Location: ' . app_url(str_starts_with($wanted, "$folder/") ? substr($wanted, strlen($folder) + 1) : ''));
        exit;
    }
}
start_session();

/** $framedBy: who may show the page inside a frame. Public booking pages pass '*'. */
function security_headers(string $framedBy = "'self'"): void
{
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; frame-src 'self' https://www.youtube-nocookie.com https://www.google.com https://maps.google.com; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; "
        . "font-src 'self' data:; object-src 'none'; base-uri 'self'; frame-ancestors $framedBy");
    if (str_starts_with(app_config()['base_url'], 'https')) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

/** Anything nobody caught: record it, tell the admin at most once in 15 minutes, show a plain message. */
function bookie_error(Throwable $ex): void
{
    error_log((string)$ex);
    try {
        $what = get_class($ex) . ': ' . $ex->getMessage() . ' in ' . basename($ex->getFile()) . ':' . $ex->getLine();
        log_event($what, 'error', 0, 0);
        if (rate_limit('alert:error', 1, 900)) {
            foreach (rows('SELECT email FROM super_admins') as $a) {
                send_mail($a['email'], 'Bookie error', mail_template('Something went wrong on Bookie', '<p>' . e($what) . '</p><p>See Admin, System Logs.</p>'));
            }
        }
    } catch (Throwable $ignored) {
    }
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $ex . "\n"); exit(1); }
    if (!headers_sent()) http_response_code(500);
    echo '<p style="font:16px sans-serif;text-align:center;margin-top:20vh">Something went wrong on our side. Please try again in a moment.</p>';
}
set_exception_handler('bookie_error');
if (PHP_SAPI !== 'cli') security_headers();
