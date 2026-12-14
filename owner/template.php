<?php
/* A full look at a template with this business's own services, before installing it. Nothing is saved. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/public.php';
require __DIR__ . '/../includes/sites.php';

$u = require_role('owner');
$tid = (int)$u['tenant_id'];
$tenant = row('SELECT * FROM tenants WHERE id = ?', [$tid]);
$sf = row('SELECT * FROM storefronts WHERE id = ? AND tenant_id = ?', [(int)get('site'), $tid])
    ?? row('SELECT * FROM storefronts WHERE tenant_id = ? ORDER BY sort_order, id LIMIT 1', [$tid]);
$key = get('t');
if (!$sf || !isset(site_templates()[$key])) { http_response_code(404); exit('Template not found.'); }

$pages = [];
foreach (template_pages($key, $sf) as $i => $p) {
    $pages[] = ['id' => $i + 1, 'slug' => $p['slug'], 'title' => $p['title'], 'is_home' => $i === 0 ? 1 : 0, 'in_nav' => $p['nav'] ? 1 : 0, 'sections' => $p['sections']];
}
$page = $pages[0];
foreach ($pages as $p) if ($p['slug'] === get('page')) $page = $p;
$link = fn (array $p) => url("owner/template.php?site={$sf['id']}&t=$key&page={$p['slug']}");

$use = $u['onboarded']
    ? '<form method="post" action="' . url("owner/editor.php?site={$sf['id']}") . '">' . csrf_field() . '<input type="hidden" name="do" value="template"><input type="hidden" name="template" value="' . e($key) . '"><button class="go">Use this template</button></form><a href="' . url("owner/editor.php?site={$sf['id']}&tab=design") . '">Back</a>'
    : '<form method="post" action="' . url('onboarding/?step=4') . '">' . csrf_field() . '<input type="hidden" name="theme" value="' . e($key) . '"><button class="go">Use this template</button></form><a href="' . url('onboarding/?step=4') . '">Back</a>';
$banner = '<div class="banner"><span>Previewing <b>' . e(site_templates()[$key]['label']) . '</b>. Nothing has changed yet.</span>' . $use . '</div>';

$sf['draft_theme'] = $key;
header('X-Frame-Options: SAMEORIGIN');
render_site($tenant, $sf, $pages, $page, $page['sections'], $link, true, '', $banner);
