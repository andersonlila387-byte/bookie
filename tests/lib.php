<?php
/* Shared by the test files. They run against the local site and database and remove what they create. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
chdir(dirname(__DIR__));
require 'includes/bootstrap.php';
require 'includes/scheduling.php';
require 'includes/catalog.php';
require 'includes/team.php';
require 'includes/public.php';
require 'includes/sites.php';
if (mail_configured()) exit("Email is set up, so tests would send real messages. Not running.\n");
if ((app_config()['env'] ?? '') !== 'local') exit("Tests only run on a local install.\n");

$GLOBALS['fails'] = 0;
function check(string $what, bool $ok, string $extra = ''): void
{
    if (!$ok) $GLOBALS['fails']++;
    echo ($ok ? '  PASS ' : '  FAIL ') . $what . ($ok || $extra === '' ? '' : "  [$extra]") . "\n";
}

/** A browser: keeps cookies, understands business addresses on this computer. */
function browser(): Closure
{
    $ch = curl_init();
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 60]);
    return function (string $url, $post = null, bool $follow = true, array $headers = []) use ($ch): array {
        $hops = 0;
        do {
            $host = (string)parse_url($url, PHP_URL_HOST);
            curl_setopt($ch, CURLOPT_RESOLVE, [$host . ':' . (parse_url($url, PHP_URL_PORT) ?: 80) . ':127.0.0.1']);
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_HTTPGET, true);
            if ($post !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
            curl_setopt($ch, CURLOPT_HEADER, true);
            $raw = (string)curl_exec($ch);
            $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $out = ['code' => curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'head' => substr($raw, 0, $size), 'body' => substr($raw, $size),
                    'url' => $url, 'to' => curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: ''];
            $post = null;
            $url = $out['to'];
        } while ($follow && $url && ++$hops < 6);
        return $out;
    };
}

/** The first hidden anti-forgery field on a page, as post data. */
function csrf(array $page): array
{
    return preg_match('/name="_csrf" value="([^"]+)"/', $page['body'], $m) ? ['_csrf' => $m[1]] : [];
}
function form(array $data): string { return http_build_query($data); }
function clean_page(array $page): bool { return $page['code'] === 200 && !preg_match('~(Warning|Fatal error|Deprecated|Notice)(</b>)?:~', $page['body']); }

/** Remembers the newest rows so cleanup removes only what the test added. */
function test_start(): array
{
    $last = [];
    foreach (['rate_limits', 'email_outbox', 'system_logs', 'webhook_events'] as $t) $last[$t] = (int)val("SELECT COALESCE(MAX(id),0) FROM $t");
    $last['uploads'] = glob('uploads/*');
    return $last;
}
function test_end(array $last, array $tenantIds): void
{
    foreach ($tenantIds as $tid) {
        foreach (['ledger_entries', 'payouts', 'payments'] as $t) q("DELETE FROM $t WHERE tenant_id = ?", [$tid]);
        q('DELETE FROM tenants WHERE id = ?', [$tid]);
    }
    drop_orphan_accounts();
    foreach (['rate_limits', 'email_outbox', 'system_logs', 'webhook_events'] as $t) q("DELETE FROM $t WHERE id > ?", [$last[$t]]);
    foreach (array_diff(glob('uploads/*'), $last['uploads']) as $f) if (is_file($f)) unlink($f);
}

const TEST_PASSWORD = 'Test#Only2026';

/** A ready business with one owner who takes bookings. Returns [tenant row, owner row, storefront row]. */
function make_business(string $name, string $email, bool $live = true): array
{
    $tid = create_tenant($name, 'NG');
    $uid = insert('users', ['tenant_id' => $tid, 'name' => 'Sample Owner', 'email' => $email,
        'role' => 'owner', 'created_at' => now_utc()]);
    link_account($uid, $email, password_hash(TEST_PASSWORD, PASSWORD_DEFAULT), true);
    $sf = null;
    if ($live) {
        $sf = create_storefront($tid, $name, 'barber', 'ember');
        import_menu($tid, $sf, bookie_industries()['barber']['menu'], 'NGN', [$uid]);
        save_hours($tid, $uid, array_fill_keys([1, 2, 3, 4, 5, 6, 7], ['09:00', '17:00']));
        q('UPDATE tenants SET onboarded = 1 WHERE id = ?', [$tid]);
        $sf = row('SELECT * FROM storefronts WHERE id = ?', [$sf]);
        ensure_pages($sf);
        publish_site($sf);
        $sf = row('SELECT * FROM storefronts WHERE id = ?', [$sf['id']]);
    }
    return [row('SELECT * FROM tenants WHERE id = ?', [$tid]), row('SELECT * FROM users WHERE id = ?', [$uid]), $sf];
}

/** Signs in and returns the browser. */
function sign_in(string $email): Closure
{
    $b = browser();
    $b(app_url('login.php'), form(csrf($b(app_url('login.php'))) + ['email' => $email, 'password' => TEST_PASSWORD]));
    return $b;
}

/** A signed-up person on a business, with the test password. */
function add_user(int $tenantId, string $name, string $email, string $role = 'staff'): int
{
    $id = insert('users', ['tenant_id' => $tenantId, 'name' => $name, 'email' => $email, 'role' => $role, 'created_at' => now_utc()]);
    link_account($id, $email, password_hash(TEST_PASSWORD, PASSWORD_DEFAULT), true);
    return $id;
}
