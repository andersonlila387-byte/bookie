<?php
/* A business's public website: on its own address, or under /booking/tenant/{name}/ without a root domain. */
require_once __DIR__ . '/../includes/public.php';
require_once __DIR__ . '/../includes/sites.php';

$hostSlug = tenant_host_slug();
if ($hostSlug !== null) {
    $folder = base_parts()[2];
    $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $path = str_starts_with($path, "$folder/") ? substr($path, strlen($folder) + 1) : ltrim($path, '/');
    if (preg_match('~^(index\.php|booking/store(\.php)?)$~', $path)) $path = '';
} else $path = get('path');
$path = trim($path, '/');
$slug = $hostSlug ?? get('tenant');

$offline = function (): never {
    http_response_code(404);
    auth_start('Not found', 'Page not available', 'This booking page does not exist or is offline.');
    auth_end();
    exit;
};
// an old address moves to the new one; the old folder style moves to the business's own address
$moved = function (string $to) use ($path): never {
    $query = $_GET;
    unset($query['tenant'], $query['path'], $query['storefront'], $query['service']);
    header('Location: ' . tenant_url($to, $path) . ($query ? '?' . http_build_query($query) : ''), true, 301);
    exit;
};

$t = public_tenant($slug);
if ($path !== 'manage') security_headers('*');   // a business may put its own website in a frame
if (!$t) {
    $now = val("SELECT t.slug FROM tenant_slug_history h JOIN tenants t ON t.id = h.tenant_id WHERE h.slug = ? AND t.status = 'active'", [$slug]);
    if ($now) $moved($now);
    $offline();
}
if ($hostSlug === null && root_domain() !== '') $moved($slug);
$tid = (int)$t['id'];
$storefronts = rows('SELECT * FROM storefronts WHERE tenant_id = ? ORDER BY sort_order, id', [$tid]);

if ($path === 'manage') { require __DIR__ . '/manage.php'; exit; }
if ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($storefronts as $x) {
        $base = count($storefronts) === 1 ? '' : "s/{$x['slug']}/";
        foreach (rows('SELECT slug, is_home FROM site_pages WHERE storefront_id = ? AND published IS NOT NULL ORDER BY sort_order', [$x['id']]) as $p) {
            echo '<url><loc>' . e(tenant_url($t['slug'], $base . ($p['is_home'] ? '' : $p['slug']))) . '</loc></url>';
        }
    }
    echo '</urlset>';
    exit;
}

// work out which website and which page
$parts = $path === '' ? [] : explode('/', $path);
$sf = null;
$deep = '';
if (($parts[0] ?? '') === 's') {
    foreach ($storefronts as $x) if ($x['slug'] === ($parts[1] ?? '')) $sf = $x;
    if (!$sf) $offline();
    $parts = array_slice($parts, 2);
} elseif (($parts[0] ?? '') === 'book' && isset($parts[1])) {
    $service = row('SELECT s.slug, c.storefront_id FROM services s JOIN service_categories c ON c.id = s.category_id WHERE s.tenant_id = ? AND s.slug = ? AND s.is_active = 1', [$tid, $parts[1]]);
    if (!$service) $offline();
    foreach ($storefronts as $x) if ((int)$x['id'] === (int)$service['storefront_id']) $sf = $x;
    $deep = $service['slug'];
    $parts = [];
}
if (!$sf && count($storefronts) === 1) $sf = $storefronts[0];

if (!$sf) {   // several websites: a list of them
    if ($parts) $offline();
    html_head($t['name'], 'bg-slate-50 font-sans text-slate-900');
    echo '<main class="mx-auto max-w-4xl px-4 py-16"><h1 class="text-4xl font-bold">' . e($t['name']) . '</h1><p class="mt-2 text-slate-500">' . e($t['description'] ?: 'Choose where you want to book.') . '</p><div class="mt-8 grid gap-4 sm:grid-cols-2">';
    foreach ($storefronts as $x) echo '<a class="card p-6 hover:border-accent" href="' . e(bookie_storefront_url($t['slug'], $x['slug'])) . '"><h2 class="text-xl font-bold">' . e($x['name']) . '</h2><p class="mt-1 text-sm text-slate-500">' . e($x['hero_subtitle']) . '</p></a>';
    if (!$storefronts) echo '<p class="text-slate-500">Nothing is published yet.</p>';
    echo '</div></main></body></html>';
    exit;
}

ensure_pages($sf);
$sf = row('SELECT * FROM storefronts WHERE id = ?', [$sf['id']]);
$pages = rows('SELECT * FROM site_pages WHERE storefront_id = ? AND published IS NOT NULL ORDER BY is_home DESC, sort_order, id', [$sf['id']]);
if (!$pages) {   // installed but not published yet
    html_head($t['name'] . ' · Coming soon', 'bg-slate-50 font-sans text-slate-900');
    echo '<meta name="robots" content="noindex"><main class="grid min-h-dvh place-items-center px-5 text-center"><div><h1 class="text-4xl font-bold">' . e($sf['name']) . '</h1><p class="mt-3 text-slate-500">Our website is almost ready. Please check back soon.</p></div></main></body></html>';
    exit;
}
$wanted = $parts[0] ?? '';
$page = null;
foreach ($pages as $p) if (($wanted === '' && $p['is_home']) || $p['slug'] === $wanted) { $page = $p; break; }
if (!$page || count($parts) > 1) $offline();

$base = count($storefronts) === 1 ? '' : "s/{$sf['slug']}/";
$link = fn (array $p) => tenant_url($t['slug'], $base . ($p['is_home'] ? '' : $p['slug']));
render_site($t, $sf, $pages, $page, page_sections($page['published']), $link, false, $deep);
