<?php
/**
 * Every address Bookie builds. The main site comes from config 'base_url'. When config 'root_domain' is set,
 * each business also has its own address, business.root_domain. The visitor's Host header is only used after
 * it matches that pattern.
 */

/** Names no business may take: they are, or may become, parts of the platform. */
const RESERVED_SUBDOMAINS = ['www', 'app', 'admin', 'api', 'mail', 'smtp', 'ftp', 'static', 'assets', 'cdn', 'status', 'help', 'support',
    'billing', 'pay', 'docs', 'blog', 'dev', 'test', 'staging', 'ns1', 'ns2', 'webmail', 'autodiscover', 'bookie', 'login', 'signup'];

/** First part of the admin area's web address. Kept private: set 'admin_path' in config.php. */
function admin_path(): string
{
    $p = strtolower((string)(app_config()['admin_path'] ?? ''));
    return preg_match('/^[a-z0-9-]{3,60}$/', $p) ? $p : 'admin';
}

function root_domain(): string { return strtolower(trim((string)(app_config()['root_domain'] ?? ''), '. ')); }

/** scheme, port suffix and folder of the main site, e.g. ['http', '', '/bookie'] */
function base_parts(): array
{
    $u = parse_url(app_config()['base_url']);
    return [$u['scheme'] ?? 'http', isset($u['port']) ? ':' . $u['port'] : '', rtrim($u['path'] ?? '', '/')];
}

/** The business label when this request arrived on a business address, else null. */
function tenant_host_slug(): ?string
{
    $root = root_domain();
    if ($root === '' || PHP_SAPI === 'cli') return null;
    $host = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    if (!str_ends_with($host, ".$root")) return null;
    $label = substr($host, 0, -strlen($root) - 1);
    return preg_match('/^[a-z0-9-]{1,63}$/', $label) && !in_array($label, RESERVED_SUBDOMAINS, true) ? $label : null;
}

/** A business's own address. Without a root domain it is a folder of the main site. */
function tenant_url(string $slug, string $path = ''): string
{
    [$scheme, $port, $folder] = base_parts();
    $base = root_domain() !== '' ? "$scheme://$slug." . root_domain() . "$port$folder" : rtrim(app_config()['base_url'], '/') . "/booking/tenant/$slug";
    return "$base/" . ltrim($path, '/');
}

/** Address on the main site, whichever host the request came to. */
function app_url(string $path = ''): string
{
    // code refers to admin pages as "admin/..."; visitors only ever see the private address
    $path = preg_replace('~^/?admin(?=/|\?|$)~', admin_path(), $path);
    // addresses are shown without .php (see .htaccess); services registered elsewhere keep theirs
    if (!preg_match('~^/?(webhook/|integrations/callback|api/)~', $path)) {
        $path = preg_replace(['~(^|/)index\.php(?=$|[?#])~', '~\.php(?=$|[?#])~'], ['$1', ''], $path);
    }
    return rtrim(app_config()['base_url'], '/') . '/' . ltrim($path, '/');
}

/** Like app_url, but stays on the business address while the visitor is on one (same-origin assets and API). */
function url(string $path = ''): string
{
    $full = app_url($path);
    $slug = tenant_host_slug();
    if ($slug === null) return $full;
    return tenant_url($slug, substr($full, strlen(rtrim(app_config()['base_url'], '/')) + 1));
}

function asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}
function bookie_public_url(string $tenantSlug): string { return tenant_url($tenantSlug); }
function bookie_storefront_url(string $tenantSlug, string $storefrontSlug): string { return tenant_url($tenantSlug, "s/$storefrontSlug/"); }
function bookie_service_url(string $tenantSlug, string $serviceSlug): string { return tenant_url($tenantSlug, "book/$serviceSlug"); }
function bookie_manage_url(array $appt): string
{
    $query = "?ref={$appt['reference']}&token={$appt['manage_token']}";
    if (root_domain() === '') return app_url("booking/manage.php$query");
    static $slugs = [];
    $tid = (int)$appt['tenant_id'];
    $slugs[$tid] ??= (string)val('SELECT slug FROM tenants WHERE id = ?', [$tid]);
    return tenant_url($slugs[$tid], "manage$query");
}

/** 3 to 63 letters, numbers and inner hyphens, not reserved. */
function valid_tenant_slug(string $s): bool
{
    return (bool)preg_match('/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/', $s) && !in_array($s, RESERVED_SUBDOMAINS, true);
}
/** Free for this business: not used now or in the past by another one. */
function tenant_slug_free(string $slug, int $tenantId = 0): bool
{
    return !val('SELECT 1 FROM tenants WHERE slug = ? AND id <> ?', [$slug, $tenantId])
        && !val('SELECT 1 FROM tenant_slug_history WHERE slug = ? AND tenant_id <> ?', [$slug, $tenantId]);
}
/** A usable address made from a business name. */
function new_tenant_slug(string $name): string
{
    $base = trim(substr(slugify($name), 0, 55), '-');
    if (!valid_tenant_slug($base)) $base = trim("$base-studio", '-');
    for ($i = 1; ; $i++) {
        $slug = $i === 1 ? $base : "$base-$i";
        if (tenant_slug_free($slug)) return $slug;
    }
}
/** Changes a business's address and keeps the old one for redirects. Returns an error message or null. */
function change_tenant_slug(int $tenantId, string $slug): ?string
{
    $slug = strtolower(trim($slug));
    $old = (string)val('SELECT slug FROM tenants WHERE id = ?', [$tenantId]);
    if ($slug === $old) return null;
    if (!valid_tenant_slug($slug)) return 'Use 3 to 63 letters, numbers or hyphens. Some names are reserved.';
    if (!tenant_slug_free($slug, $tenantId)) return 'That web address is already taken.';
    q('INSERT IGNORE INTO tenant_slug_history (slug, tenant_id, created_at) VALUES (?,?,?)', [$old, $tenantId, now_utc()]);
    q('DELETE FROM tenant_slug_history WHERE slug = ? AND tenant_id = ?', [$slug, $tenantId]);
    q('UPDATE tenants SET slug = ? WHERE id = ?', [$slug, $tenantId]);
    return null;
}
