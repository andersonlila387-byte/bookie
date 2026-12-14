<?php
require __DIR__ . '/lib.php';
require_once 'includes/public.php';
require_once 'includes/sites.php';
$start = test_start();
$ids = [];
try {
    // setup from a brand new account
    [$t] = make_business('Sample Setup Co', 'web-owner@example.com', false);
    $ids[] = $t['id'];
    $tid = (int)$t['id'];
    $b = sign_in('web-owner@example.com');
    $at = fn (int $n) => app_url("onboarding/?step=$n");
    $p = $b($at(1));
    $c = csrf($p);
    check('setup shows the web address field', str_contains($p['body'], 'name="slug"'));
    check('address check says a reserved name is taken', str_contains($b(app_url('onboarding/?check=admin'))['body'], '"ok":false'));
    check('address check says a free name is free', str_contains($b(app_url('onboarding/?check=sample-free-name-1'))['body'], '"ok":true'));
    $b($at(1), $c + ['name' => 'Sample Setup Co', 'slug' => 'sample-jtech-t', 'country' => 'NG', 'currency' => 'NGN', 'timezone' => 'Africa/Lagos']);
    check('owner picks the address', val('SELECT slug FROM tenants WHERE id = ?', [$tid]) === 'sample-jtech-t');
    $b($at(2), form($c + ['industry' => 'barber', 'action' => 'pick']));
    $b($at(2), form($c + ['keep' => [0 => 1, 1 => 1], 'price' => [0 => 3500, 1 => 1700]]));
    $b($at(3), form($c + ['take' => '1', 'day' => array_fill(1, 6, 1), 'from' => array_fill(1, 6, '09:00'), 'to' => array_fill(1, 6, '17:00'), 'staff_email' => '']));
    check('step 4 offers the templates', str_contains($b($at(4))['body'], 'Choose your website template'));
    $p = $b($at(4), form($c + ['theme' => 'frame']));
    check('choosing a template opens the editor', str_contains($p['url'], 'owner/editor') && clean_page($p), $p['url']);
    check('seven pages are installed as a draft', (int)val('SELECT COUNT(*) FROM site_pages WHERE tenant_id = ? AND published IS NULL', [$tid]) === 7);
    $home = tenant_url('sample-jtech-t');
    check('visitors see coming soon until it is published', str_contains(browser()($home)['body'], 'almost ready'));
    $siteId = val('SELECT id FROM storefronts WHERE tenant_id = ?', [$tid]);
    $editor = app_url("owner/editor.php?site=$siteId");
    $b($editor, csrf($b($editor)) + ['do' => 'golive']);
    check('publishing puts the website online at its address', str_contains(browser()($home)['body'], 'tpl-frame'));

    // editing
    $sf = row('SELECT * FROM storefronts WHERE tenant_id = ?', [$tid]);
    $page = row('SELECT * FROM site_pages WHERE tenant_id = ? AND is_home = 1', [$tid]);
    $ed = app_url("owner/editor.php?site={$sf['id']}&page={$page['id']}&tab=pages");
    $p = $b($ed);
    $c = csrf($p);
    check('editor opens with the sections', clean_page($p) && str_contains($p['body'], 'Header banner') && str_contains($p['body'], 'Booking call to action'));
    $secs = json_decode($page['draft'], true);
    $post = fn (array $secs, string $do, array $more = []) => $c + $more + ['do' => $do, 'page_title' => 'Home', 'in_nav' => '1',
        'sec' => array_map(fn ($s) => ['type' => $s['type']] + $s['data'], $secs)];
    $secs[0]['data']['title'] = 'Edited headline <b>x</b>';
    $r = $b($ed, form($post($secs, 'autosave')), false);
    check('typing saves a draft', $r['code'] === 204);
    check('the draft is not online yet', !str_contains(browser()($home)['body'], 'Edited headline'));
    $prev = $b(app_url("owner/preview.php?site={$sf['id']}&page={$page['id']}"));
    check('preview shows the draft, with tags made harmless', str_contains($prev['body'], 'Edited headline &lt;b&gt;'));
    $b($ed, form($post($secs, 'publish')));
    check('publishing puts it online', str_contains(browser()($home)['body'], 'Edited headline'));

    $b($ed, form($post($secs, 'down:0')));
    check('sections can be reordered', json_decode(val('SELECT draft FROM site_pages WHERE id = ?', [$page['id']]), true)[1]['type'] === 'hero');
    $now = json_decode(val('SELECT draft FROM site_pages WHERE id = ?', [$page['id']]), true);
    $b($ed, form($post($now, 'add', ['new_type' => 'gallery'])));
    $now = json_decode(val('SELECT draft FROM site_pages WHERE id = ?', [$page['id']]), true);
    check('a section can be added', count($now) === 7 && end($now)['type'] === 'gallery');

    $png = sys_get_temp_dir() . '/bk_test.png';
    $img = imagecreatetruecolor(40, 30); imagepng($img, $png);
    $last = count($now) - 1;   // the gallery just added
    $split = array_search('text', array_column($now, 'type'), true);
    $flat = [];
    foreach (explode('&', form($post($now, 'save'))) as $pair) { [$k, $v] = explode('=', $pair, 2); $flat[urldecode($k)] = urldecode($v); }
    $b($ed, $flat + ["photos[$last]" => new CURLFile($png, 'image/png', 'a.png'), "photo[$split][image]" => new CURLFile($png, 'image/png', 'b.png')]);
    $now = json_decode(val('SELECT draft FROM site_pages WHERE id = ?', [$page['id']]), true);
    check('photos upload to a gallery and a section', count($now[$last]['data']['images'] ?? []) === 1 && str_starts_with($now[$split]['data']['image'] ?? '', 'uploads/'), json_encode($now[$last]['data'] ?? null));
    $b($ed, form($post($now, "unphoto:$last:images:0")));
    check('a photo can be removed', json_decode(val('SELECT draft FROM site_pages WHERE id = ?', [$page['id']]), true)[$last]['data']['images'] === []);
    $b($ed, form($post($now, "remove:$last")));
    check('a section can be removed', count(json_decode(val('SELECT draft FROM site_pages WHERE id = ?', [$page['id']]), true)) === 6);

    // changes made on the page itself
    $token = $c['_csrf'];
    $ajax = fn (array $data) => $b($ed, form($data + ['_csrf' => $token]), false, ['X-Editor: 1']);
    $draft = fn () => json_decode(val('SELECT draft FROM site_pages WHERE id = ?', [$page['id']]), true);
    $hero = array_search('hero', array_column($draft(), 'type'), true);
    check('words typed on the page are saved', $ajax(['do' => 'field', 'i' => $hero, 'key' => 'title', 'value' => 'Typed here'])['code'] === 200 && $draft()[$hero]['data']['title'] === 'Typed here');
    check('a picture from somewhere else is refused', $ajax(['do' => 'field', 'i' => $hero, 'key' => 'image', 'value' => 'https://example.com/x.png'])['code'] === 422);
    $ajax(['do' => 'op', 'op' => 'add', 'i' => 0, 'arg' => 'faq']);
    check('a section can be added where wanted', $draft()[1]['type'] === 'faq' && count($draft()) === 7);
    $b($ed, form($c + ['do' => 'undo']));
    check('the last change can be undone', count($draft()) === 6);
    $ajax(['do' => 'design_look', 'accent' => '#123456', 'dark' => '#222222', 'bg' => '', 'font' => 'Inter']);
    check('new colours wait for publishing', str_contains($b(app_url("owner/preview.php?site={$sf['id']}"))['body'], '--accent:#123456') && !str_contains(browser()($home)['body'], '--accent:#123456'));
    $b($ed, form($c + ['do' => 'golive']));
    check('and go online with it', str_contains(browser()($home)['body'], '--accent:#123456'));
    $b($ed, form($c + ['do' => 'design_reset']));
    $b($ed, form($c + ['do' => 'golive']));
    check("the template's own colours can be restored", !str_contains(browser()($home)['body'], '--accent:#123456'));
    $now = $draft();

    $b($ed, form($c + ['do' => 'page_add', 'title' => 'Prices']));
    $new = row("SELECT * FROM site_pages WHERE tenant_id = ? AND slug = 'prices'", [$tid]);
    check('a page can be added', (bool)$new && browser()("{$home}prices")['code'] === 404);
    $b($ed, form($post($now, 'publish')));
    check('it goes online when published', browser()("{$home}prices")['code'] === 200);
    $edNew = app_url("owner/editor.php?site={$sf['id']}&page={$new['id']}&tab=pages");
    $b($edNew, form($c + ['do' => 'save', 'page_title' => 'Our prices', 'page_slug' => 'our-prices', 'in_nav' => '1']));
    check('a page can be renamed and moved', val('SELECT slug FROM site_pages WHERE id = ?', [$new['id']]) === 'our-prices');
    $b($edNew, form($c + ['do' => 'save', 'page_title' => 'Our prices', 'page_slug' => 'owner', 'in_nav' => '1']));
    check('platform addresses cannot be used for pages', val('SELECT slug FROM site_pages WHERE id = ?', [$new['id']]) === 'our-prices');
    $b($edNew, form($c + ['do' => 'page_delete']));
    check('a page can be deleted', !val('SELECT 1 FROM site_pages WHERE id = ?', [$new['id']]));
    $b($ed, form($c + ['do' => 'page_delete']));
    check('the home page cannot be deleted', (bool)val('SELECT 1 FROM site_pages WHERE id = ?', [$page['id']]));

    $design = app_url("owner/editor.php?site={$sf['id']}&tab=design");
    $b($design, form($c + ['do' => 'design', 'footer' => 'Footer words', 'whatsapp' => '+234 801 000 0000', 'instagram' => 'javascript:alert(1)', 'meta_description' => 'Search words here']));
    $html = browser()($home)['body'];
    check('footer, WhatsApp and search text show', str_contains($html, 'Footer words') && str_contains($html, 'wa.me/2348010000000') && str_contains($html, 'Search words here'));
    check('unsafe links are dropped', !str_contains($html, 'javascript:'));
    $b($design, form($c + ['do' => 'template', 'template' => 'meridian']));
    check('another template can be tried without changing the public site', str_contains(browser()($home)['body'], 'tpl-frame'));
    check('a template can be previewed before installing', str_contains($b(app_url("owner/template.php?site={$sf['id']}&t=stride"))['body'], 'tpl-stride'));
    $b($design, form($c + ['do' => 'golive']));
    check('publishing switches the public site', str_contains(browser()($home)['body'], 'tpl-meridian'));
    $b($design, form($c + ['do' => 'offline']));
    check('it can be taken offline again', str_contains(browser()($home)['body'], 'almost ready'));

    // a kind of business that is not in the list
    [$own] = make_business('Sample Paws Co', 'web-paws@example.com', false);
    $ids[] = $own['id'];
    $pb = sign_in('web-paws@example.com');
    $pc = csrf($pb($at(2)));
    $pb($at(2), form($pc + ['industry' => 'other', 'action' => 'pick']));
    check('another kind of business can be typed in', str_contains($pb($at(2))['body'], 'name="industry_label"'));
    $pb($at(2), form($pc + ['industry_label' => 'Dog grooming', 'own_name' => ['Full groom', '', 'Nail trim'], 'own_minutes' => [90, 30, 15], 'own_price' => [9000, '', 1500]]));
    check('their own services are saved', array_column(rows('SELECT name FROM services WHERE tenant_id = ? ORDER BY id', [$own['id']]), 'name') === ['Full groom', 'Nail trim']);
    check('they are offered every template', substr_count($pb($at(4))['body'], 'name="theme"') === count(site_templates()) && count(site_templates()) >= 10);
    $pb($at(4), form($pc + ['theme' => 'bloom']));
    check('the website speaks of their business', str_contains((string)val('SELECT draft FROM site_pages WHERE tenant_id = ? AND is_home = 1', [$own['id']]), 'Dog grooming'));

    // one business cannot touch another's website
    [$other] = make_business('Sample Other Co', 'web-other@example.com');
    $ids[] = $other['id'];
    $o = sign_in('web-other@example.com');
    $oc = csrf($o(app_url('owner/websites.php')));
    check('another owner cannot preview it', $o(app_url("owner/preview.php?site={$sf['id']}"))['code'] === 404);
    $pid = val('SELECT id FROM site_pages WHERE tenant_id = ? AND is_home = 1', [$tid]);
    $before = val('SELECT draft FROM site_pages WHERE id = ?', [$pid]);
    $o(app_url("owner/editor.php?site={$sf['id']}&page=$pid"), form($oc + ['do' => 'save', 'page_title' => 'Taken over']));
    check('another owner cannot change it', val('SELECT draft FROM site_pages WHERE id = ?', [$pid]) === $before && val('SELECT title FROM site_pages WHERE id = ?', [$pid]) === 'Home');
    foreach (['owner/websites.php', 'owner/booking_page.php', 'owner/editor.php'] as $x) check("$x opens", clean_page($o(app_url($x))));
} finally {
    test_end($start, $ids);
}
exit($GLOBALS['fails'] ? 1 : 0);
