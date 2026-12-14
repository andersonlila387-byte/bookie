<?php
require __DIR__ . '/lib.php';
$start = test_start();
$ids = [];
try {
    [$a] = make_business('Sample Alpha Cuts', 'sub-a@example.com');
    $ids[] = $a['id'];
    $slug = $a['slug'];
    $b = browser();

    $home = $b(tenant_url($slug));
    check('business address shows its website', clean_page($home) && str_contains($home['body'], 'Sample Alpha Cuts') && str_contains($home['body'], 'tpl-ember'), $home['code'] . ' ' . $home['url']);
    foreach (['about', 'services', 'contact', 'book'] as $p) check("page /$p opens", clean_page($b(tenant_url($slug, $p))));
    check('unknown page is not found', $b(tenant_url($slug, 'nothing-here'))['code'] === 404);
    check('unknown business is not found', $b(tenant_url('no-such-business-here'))['code'] === 404);
    check('widget and styles stay on the business address', str_contains($home['body'], tenant_url($slug, 'assets/css/site.css')) && str_contains($home['body'], tenant_url($slug, 'booking/widget_embed')));
    check('booking form opens there', clean_page($b(tenant_url($slug, "booking/widget_embed?tenant=$slug&storefront={$home['code']}"))));

    foreach (['login', 'signup', 'owner/', 'staff/'] as $p) {
        $r = $b(tenant_url($slug, $p), null, false);
        check("/$p is sent to the main site", $r['code'] === 302 && str_starts_with($r['to'], rtrim(app_config()['base_url'], '/') . '/'), $r['code'] . ' ' . $r['to']);
    }
    $r = $b(tenant_url($slug, admin_path() . '/login'));
    check('admin sign-in is not served on a business address', $r['code'] === 404);

    $r = $b(app_url("booking/tenant/$slug/about"), null, false);
    check('old folder link redirects to the business address', $r['code'] === 301 && $r['to'] === tenant_url($slug, 'about'), $r['code'] . ' ' . $r['to']);
    check('sitemap lists the pages', str_contains($b(tenant_url($slug, 'sitemap.xml'))['body'], '<loc>' . tenant_url($slug, 'about') . '</loc>'));

    check('reserved and bad names are refused', !valid_tenant_slug('admin') && !valid_tenant_slug('api') && !valid_tenant_slug('-ab') && !valid_tenant_slug(str_repeat('a', 64)) && valid_tenant_slug('jtech'));
    check('a business called Admin gets a safe address', new_tenant_slug('Admin') === 'admin-studio');
    check('long names are shortened', strlen(new_tenant_slug(str_repeat('very long name ', 12))) <= 63);

    check('owner can change the address', change_tenant_slug((int)$a['id'], 'alpha-test-new') === null);
    $r = $b(tenant_url($slug, 'about'), null, false);
    check('old address redirects to the new one', $r['code'] === 301 && $r['to'] === tenant_url('alpha-test-new', 'about'), $r['code'] . ' ' . $r['to']);
    check('new address works', clean_page($b(tenant_url('alpha-test-new'))));
    [$c] = make_business('Sample Gamma', 'sub-c@example.com');
    $ids[] = $c['id'];
    check('nobody else can take the old address', change_tenant_slug((int)$c['id'], $slug) !== null);
} finally {
    test_end($start, $ids);
}
exit($GLOBALS['fails'] ? 1 : 0);
