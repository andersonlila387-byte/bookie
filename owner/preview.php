<?php
/* The draft of one website page, shown inside the editor. */
require __DIR__ . '/../includes/owner.php';
require __DIR__ . '/../includes/public.php';
require __DIR__ . '/../includes/sites.php';

$sf = row('SELECT * FROM storefronts WHERE id = ? AND tenant_id = ?', [(int)get('site'), $tid]);
$pages = $sf ? rows('SELECT * FROM site_pages WHERE storefront_id = ? AND tenant_id = ? ORDER BY is_home DESC, sort_order, id', [$sf['id'], $tid]) : [];
if (!$pages) { http_response_code(404); exit('Page not found.'); }
$page = $pages[0];
foreach ($pages as $p) if ((int)$p['id'] === (int)get('page')) $page = $p;
header('X-Frame-Options: SAMEORIGIN');
$tenant = row('SELECT * FROM tenants WHERE id = ?', [$tid]);
$full = get('full') === '1';   // the whole window, with the publish button
$banner = !$full ? '' : '<div class="banner"><span>This is your draft. Only you can see it.</span><form method="post" action="' . url("owner/editor.php?site={$sf['id']}&tab=design") . '">' . csrf_field()
    . '<button class="go" name="do" value="golive">Publish</button></form><a href="' . url("owner/editor.php?site={$sf['id']}&page={$page['id']}") . '">Back to editor</a></div>';
$edit = get('edit') === '1';
$link = fn (array $p) => url(($edit ? "owner/editor.php?site={$sf['id']}&page={$p['id']}" : "owner/preview.php?site={$sf['id']}&page={$p['id']}" . ($full ? '&full=1' : '')));
render_site($tenant, $sf, $pages, $page, page_sections($page['draft']), $link, true, '', $banner, $edit);
