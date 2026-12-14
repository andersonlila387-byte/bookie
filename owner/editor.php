<?php
/* Website editor: pages and sections on the left, a live preview of the draft on the right. */
require __DIR__ . '/../includes/owner.php';
require __DIR__ . '/../includes/public.php';
require __DIR__ . '/../includes/sites.php';

$sites = rows('SELECT * FROM storefronts WHERE tenant_id = ? ORDER BY sort_order, id', [$tid]);
if (!$sites) { flash('Add a website first.', 'error'); redirect('owner/websites.php'); }
$sf = $sites[0];
foreach ($sites as $x) if ((int)$x['id'] === (int)get('site')) $sf = $x;
ensure_pages($sf);
$sf = row('SELECT * FROM storefronts WHERE id = ? AND tenant_id = ?', [$sf['id'], $tid]);
$loadPages = fn () => rows('SELECT * FROM site_pages WHERE storefront_id = ? AND tenant_id = ? ORDER BY is_home DESC, sort_order, id', [$sf['id'], $tid]);
$pages = $loadPages();
$page = $pages[0];
foreach ($pages as $p) if ((int)$p['id'] === (int)get('page')) $page = $p;
$tab = get('tab') === 'design' ? 'design' : 'pages';
$here = fn (array $extra = []) => 'owner/editor.php?' . http_build_query($extra + ['site' => $sf['id'], 'page' => $page['id'], 'tab' => $tab]);

/** The sections as submitted, keeping only known kinds and fields, with any new photos saved. */
function posted_sections(): array
{
    $types = section_types();
    $file = function (string $group, $i, ?string $field = null): ?array {
        if (!isset($_FILES[$group]['tmp_name'][$i])) return null;
        $out = [];
        foreach (['tmp_name', 'error', 'size'] as $k) $out[$k] = $field === null ? $_FILES[$group][$k][$i] : ($_FILES[$group][$k][$i][$field] ?? null);
        return $out['tmp_name'] === null ? null : $out;
    };
    $sections = [];
    foreach (post_list('sec') as $i => $in) {
        $type = is_array($in) ? (string)($in['type'] ?? '') : '';
        if (!isset($types[$type])) continue;
        $data = [];
        foreach ($types[$type][1] as $key => [, $kind]) {
            if ($kind === 'images') {
                $data[$key] = array_values(array_filter((array)($in[$key] ?? []), fn ($p) => is_string($p) && site_image($p) !== ''));
                if (($new = $file('photos', $i)) && count($data[$key]) < 12 && ($saved = save_image('photos', 2097152, $new))) $data[$key][] = $saved;
            } elseif ($kind === 'image') {
                $data[$key] = is_string($in[$key] ?? null) && site_image($in[$key]) !== '' ? $in[$key] : '';
                if (($new = $file('photo', $i, $key)) && ($saved = save_image('photo', 2097152, $new))) $data[$key] = $saved;
            } else {
                $data[$key] = mb_substr(is_string($in[$key] ?? null) ? trim($in[$key]) : '', 0, $kind === 'line' ? 160 : 3000);
            }
        }
        $sections[] = section($type, $data);
        if (count($sections) >= 20) break;
    }
    return $sections;
}

/** Saves a page's draft, remembering the one before it for Undo. */
function save_draft(array $page, int $tid, array $sections): void
{
    $json = json_encode(array_values($sections));
    if ($json === $page['draft']) return;
    $undo = $_SESSION['undo'][$page['id']] ?? [];
    $undo[] = $page['draft'];
    $_SESSION['undo'][$page['id']] = array_slice($undo, -30);
    q('UPDATE site_pages SET draft = ?, updated_at = ? WHERE id = ? AND tenant_id = ?', [$json, now_utc(), $page['id'], $tid]);
}
function save_settings(array $sf, int $tid, array $settings): void
{
    q('UPDATE storefronts SET settings = ? WHERE id = ? AND tenant_id = ?', [json_encode($settings), $sf['id'], $tid]);
}
/** One field of one section, cleaned the same way as the form. */
function clean_field(string $kind, string $value): string
{
    if ($kind === 'image' || $kind === 'images') {
        if (site_image($value) === '') throw new RuntimeException('That picture could not be used.');
        return $value;
    }
    return mb_substr(trim($value), 0, $kind === 'line' ? 160 : 3000);
}
function posted_look(): array
{
    $out = [];
    foreach (['accent', 'dark', 'bg'] as $k) $out[$k] = preg_match('/^#[0-9a-f]{6}$/i', post($k)) ? strtolower(post($k)) : '';
    $out['font'] = isset(SITE_FONTS[post('font')]) ? post('font') : '';
    return $out;
}

// changes made directly on the page
if (is_post() && !empty($_SERVER['HTTP_X_EDITOR'])) {
    $reply = [];
    try {
        $do = post('do');
        $sections = page_sections($page['draft']);
        $types = section_types();
        $i = (int)post('i');
        if ($do === 'field') {
            $key = post('key');
            $kind = $types[$sections[$i]['type'] ?? ''][1][$key][1] ?? null;
            if ($kind === null) throw new RuntimeException('That part cannot be changed. Refresh the page.');
            $value = clean_field($kind, (string)($_POST['value'] ?? ''));
            if ($kind === 'images') {
                $list = array_values((array)($sections[$i]['data'][$key] ?? []));
                $k = post('k') === '' ? count($list) : max(0, min(count($list), (int)post('k')));
                if ($k >= 12) throw new RuntimeException('A gallery holds up to 12 photos.');
                $list[$k] = $value;
                $sections[$i]['data'][$key] = $list;
            } else $sections[$i]['data'][$key] = $value;
            save_draft($page, $tid, $sections);
        } elseif ($do === 'op') {
            $op = post('op');
            if ($op === 'remove' && isset($sections[$i])) array_splice($sections, $i, 1);
            elseif ($op === 'up' && $i > 0 && isset($sections[$i])) [$sections[$i - 1], $sections[$i]] = [$sections[$i], $sections[$i - 1]];
            elseif ($op === 'down' && isset($sections[$i + 1])) [$sections[$i], $sections[$i + 1]] = [$sections[$i + 1], $sections[$i]];
            elseif ($op === 'add' && isset($types[post('arg')]) && count($sections) < 20) array_splice($sections, $i + 1, 0, [section(post('arg'), ['title' => $types[post('arg')][0]])]);
            elseif ($op === 'unphoto' && is_array($sections[$i]['data']['images'] ?? null)) array_splice($sections[$i]['data']['images'], (int)post('arg'), 1);
            save_draft($page, $tid, $sections);
        } elseif ($do === 'autosave') {
            $sections = posted_sections();
            $title = mb_substr(post('page_title'), 0, 80) ?: $page['title'];
            save_draft($page, $tid, $sections);
            q('UPDATE site_pages SET title = ?, in_nav = ? WHERE id = ? AND tenant_id = ?', [$title, post('in_nav') === '1' ? 1 : 0, $page['id'], $tid]);
        } elseif ($do === 'upload') {
            $path = save_image('file', 8388608);
            if (!$path) throw new RuntimeException('Choose a picture.');
            $reply = ['path' => $path, 'url' => asset($path)];
        } elseif ($do === 'logo') {
            $logo = save_image('file', 8388608, null, 600, true);
            if (!$logo) throw new RuntimeException('Choose a picture.');
            q('UPDATE tenants SET logo_url = ? WHERE id = ?', [$logo, $tid]);
        } elseif ($do === 'setting' && post('key') === 'footer') {
            save_settings($sf, $tid, ['footer' => mb_substr(post('value'), 0, 300)] + site_settings($sf));
        } elseif ($do === 'page_title' && post('value') !== '') {
            q('UPDATE site_pages SET title = ? WHERE id = ? AND tenant_id = ?', [mb_substr(post('value'), 0, 80), $page['id'], $tid]);
        } elseif ($do === 'design_look') {
            save_settings($sf, $tid, ['design_draft' => posted_look()] + site_settings($sf));
        } else throw new RuntimeException('Nothing to save.');
    } catch (RuntimeException $ex) {
        json_out(['error' => $ex->getMessage()], 422);
    }
    json_out($reply + ['ok' => true]);
}

if (is_post()) {
    [$do, $arg] = array_pad(explode(':', post('do', 'save'), 3), 2, '');
    $own = [$page['id'], $tid];
    try {
        if (in_array($do, ['save', 'autosave', 'publish', 'add', 'up', 'down', 'remove', 'unphoto'], true)) {
            $sections = posted_sections();
            $i = (int)$arg;
            if ($do === 'add' && isset(section_types()[post('new_type')]) && count($sections) < 20) $sections[] = section(post('new_type'), ['title' => section_types()[post('new_type')][0]]);
            if ($do === 'remove') array_splice($sections, $i, 1);
            if (($do === 'up' && $i > 0 && isset($sections[$i])) || ($do === 'down' && isset($sections[$i + 1]))) {
                $j = $do === 'up' ? $i - 1 : $i + 1;
                [$sections[$i], $sections[$j]] = [$sections[$j], $sections[$i]];
            }
            if ($do === 'unphoto') {
                $bits = explode(':', post('do'));
                [$key, $k] = [$bits[2] ?? '', (int)($bits[3] ?? -1)];
                if (isset($sections[$i]['data'][$key])) {
                    if (is_array($sections[$i]['data'][$key])) array_splice($sections[$i]['data'][$key], $k, 1);
                    else $sections[$i]['data'][$key] = '';
                }
            }
            $title = mb_substr(post('page_title'), 0, 80) ?: $page['title'];
            $slug = $page['slug'];
            if (!$page['is_home'] && post('page_slug') !== '' && post('page_slug') !== $slug) {
                $slug = substr(slugify(post('page_slug')), 0, 60);
                if (in_array($slug, RESERVED_PAGES, true) || val('SELECT 1 FROM site_pages WHERE storefront_id = ? AND slug = ? AND id <> ?', [$sf['id'], $slug, $page['id']])) {
                    flash('That page address is already used or reserved.', 'error');
                    $slug = $page['slug'];
                }
            }
            save_draft($page, $tid, $sections);
            q('UPDATE site_pages SET title = ?, slug = ?, in_nav = ? WHERE id = ? AND tenant_id = ?', [$title, $slug, post('in_nav') === '1' ? 1 : 0, ...$own]);
            if ($do === 'autosave') { http_response_code(204); exit; }
            if ($do === 'publish') {
                publish_site($sf);
                log_event("Website {$sf['name']} published", 'info', $tid);
                flash('Published. Your website is online and up to date.');
            } elseif ($do === 'save') flash('Draft saved. Publish when you are ready.');
        } elseif ($do === 'undo') {
            $undo = $_SESSION['undo'][$page['id']] ?? [];
            if (!$undo) throw new RuntimeException('There is nothing to undo on this page.');
            q('UPDATE site_pages SET draft = ?, updated_at = ? WHERE id = ? AND tenant_id = ?', [array_pop($undo), now_utc(), ...$own]);
            $_SESSION['undo'][$page['id']] = $undo;
            flash('Last change undone.');
        } elseif ($do === 'golive') {
            publish_site($sf);
            log_event("Website {$sf['name']} published", 'info', $tid);
            flash('Published. Your website is online and up to date.');
        } elseif ($do === 'offline') {
            unpublish_site($sf);
            log_event("Website {$sf['name']} taken offline", 'info', $tid);
            flash('Your website is no longer public. Your draft is kept.');
        } elseif ($do === 'page_add') {
            $title = mb_substr(post('title'), 0, 80);
            if ($title === '') throw new RuntimeException('Give the page a name.');
            if (count($pages) >= 12) throw new RuntimeException('A website can have up to 12 pages.');
            $base = substr(slugify($title), 0, 55);
            for ($n = 1; ; $n++) {
                $slug = $n === 1 ? $base : "$base-$n";
                if (!in_array($slug, RESERVED_PAGES, true) && !val('SELECT 1 FROM site_pages WHERE storefront_id = ? AND slug = ?', [$sf['id'], $slug])) break;
            }
            $id = insert('site_pages', ['tenant_id' => $tid, 'storefront_id' => $sf['id'], 'slug' => $slug, 'title' => $title, 'sort_order' => count($pages),
                'draft' => json_encode([section('text', ['title' => $title, 'text' => 'Write something here.'])]), 'updated_at' => now_utc()]);
            flash("\"$title\" added. It goes online when you publish.");
            redirect($here(['page' => $id]));
        } elseif ($do === 'page_delete') {
            if ($page['is_home']) throw new RuntimeException('The home page cannot be deleted.');
            q('DELETE FROM site_pages WHERE id = ? AND tenant_id = ?', $own);
            flash("\"{$page['title']}\" was deleted.");
            redirect($here(['page' => $pages[0]['id']]));
        } elseif ($do === 'page_up' || $do === 'page_down') {
            $order = array_column($pages, 'id');
            $i = array_search($page['id'], $order);
            $j = $do === 'page_up' ? $i - 1 : $i + 1;
            if ($j >= 1 && $i >= 1 && isset($order[$j])) [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
            foreach ($order as $n => $id) q('UPDATE site_pages SET sort_order = ? WHERE id = ? AND tenant_id = ?', [$n, $id, $tid]);
        } elseif ($do === 'design') {
            $settings = ['footer' => mb_substr(post('footer'), 0, 300), 'meta_description' => mb_substr(post('meta_description'), 0, 200),
                'whatsapp' => mb_substr(preg_replace('/[^0-9+ ]/', '', post('whatsapp')), 0, 20), 'logo_plate' => post('logo_plate') === '1'];
            foreach (['instagram', 'facebook'] as $k) $settings[$k] = preg_match('~^https://\S+$~i', post($k)) ? mb_substr(post($k), 0, 200) : '';
            save_settings($sf, $tid, $settings + site_settings($sf));
            if ($logo = save_image('logo', 8388608, null, 600, true)) q('UPDATE tenants SET logo_url = ? WHERE id = ?', [$logo, $tid]);
            flash('Saved.');
        } elseif ($do === 'design_reset') {
            save_settings($sf, $tid, ['design_draft' => ['accent' => '', 'dark' => '', 'bg' => '', 'font' => '']] + site_settings($sf));
            flash('Back to the template’s own colours and font. Publish to apply it.');
        } elseif ($do === 'template' && isset(site_templates()[post('template')])) {
            install_template($sf, post('template'));
            log_event('Installed the ' . post('template') . ' template', 'info', $tid);
            flash(site_templates()[post('template')]['label'] . ' template installed as a draft. Look it over, then press Publish.');
            redirect('owner/editor.php?site=' . $sf['id']);
        }
    } catch (RuntimeException $ex) { flash($ex->getMessage(), 'error'); }
    redirect($here());
}

$sections = page_sections($page['draft']);
$set = site_settings($sf);
$types = section_types();
$set = site_settings($sf);
$look = site_design($set, true);
$tenantLogo = (string)val('SELECT logo_url FROM tenants WHERE id = ?', [$tid]);
$view = bookie_storefront_url($u['tenant_slug'], $sf['slug']);
if (count($sites) === 1) $view = bookie_public_url($u['tenant_slug']);
$current = template_key($sf['draft_theme'] ?: $sf['theme']);
$live = site_is_live((int)$sf['id']);
$changed = !$live || $current !== $sf['theme'] || isset($set['design_draft']) || array_filter($pages, fn ($p) => $p['draft'] !== $p['published']);
header('X-Frame-Options: SAMEORIGIN');
html_head('Website editor · Bookie', 'bg-slate-100 font-sans text-slate-800');
$tabLink = fn (string $key, string $label) => '<a href="' . url($here(['tab' => $key])) . '" class="flex-1 rounded-lg py-1.5 text-center text-sm font-semibold ' . ($tab === $key ? 'bg-white text-accent shadow-sm' : 'text-slate-500') . '">' . $label . '</a>';
$mini = fn (string $do, string $label, string $title, string $form = 'page-form', string $extra = '') => '<button form="' . $form . '" name="do" value="' . $do . '" title="' . $title . '" aria-label="' . $title . '" class="rounded-md px-1.5 py-0.5 text-sm text-slate-400 hover:bg-slate-100 hover:text-slate-900" ' . $extra . '>' . $label . '</button>';
?>
<div class="flex min-h-dvh flex-col lg:h-dvh">
  <header class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-white px-4 py-2.5">
    <a class="btn-ghost btn-sm" href="<?= url('owner/') ?>">← Dashboard</a>
    <?php if (count($sites) > 1): ?><nav class="flex gap-1"><?php foreach ($sites as $x) echo '<a class="btn-sm ' . ($x['id'] === $sf['id'] ? 'btn-dark' : 'btn-ghost') . '" href="' . url('owner/editor.php?site=' . $x['id']) . '">' . e($x['name']) . '</a>'; ?></nav>
    <?php else: ?><b class="text-sm"><?= e($sf['name']) ?></b><?php endif ?>
    <span class="mr-auto text-xs <?= $changed ? 'text-amber-600' : 'text-slate-400' ?>" data-state><?= !$live ? 'Not public yet' : ($changed ? 'You have changes to publish' : 'Published') ?></span>
    <div class="hidden gap-1 lg:flex" role="group" aria-label="Screen size"><?php foreach (['100%' => 'Computer', '820px' => 'Tablet', '390px' => 'Phone'] as $w => $label) echo '<button type="button" class="btn-ghost btn-sm aria-pressed:!bg-slate-900 aria-pressed:!text-white" data-width="' . $w . '" aria-pressed="' . ($w === '100%' ? 'true' : 'false') . '">' . $label . '</button>'; ?></div>
    <form method="post"><?= csrf_field() ?><button name="do" value="undo" class="btn-ghost btn-sm"<?= empty($_SESSION['undo'][$page['id']]) ? ' disabled' : '' ?>>Undo</button></form>
    <a class="btn-ghost btn-sm" href="<?= url("owner/preview.php?site={$sf['id']}&page={$page['id']}&full=1") ?>">Preview</a>
    <?php if ($live): ?><a class="btn-ghost btn-sm" href="<?= e($view) ?>" target="_blank" rel="noopener">View website ↗</a><?php endif ?>
    <?php if ($tab === 'pages'): ?><button form="page-form" name="do" value="publish" class="btn-primary btn-sm">Publish</button>
    <?php else: ?><form method="post"><?= csrf_field() ?><button name="do" value="golive" class="btn-primary btn-sm">Publish</button></form><?php endif ?>
  </header>

  <div class="grid min-h-0 flex-1 lg:grid-cols-[24rem_minmax(0,1fr)]">
    <div class="min-h-0 overflow-y-auto border-r border-slate-200 bg-slate-50 p-4">
      <?= flash_html() ?>
      <?php if (get('welcome')): ?><p class="mb-3 rounded-lg bg-accent/10 p-3 text-sm text-accent">Your website is installed. Change any text or photo here, press Preview to see it full size, then Publish to put it online.</p><?php endif ?>
      <p class="mb-3 rounded-lg border border-sky-200 bg-sky-50 p-3 text-xs text-sky-900">Click any words on your page to change them. Click a picture to replace it, or your name to add a logo. Point at a section to move, add or remove it.</p>
      <div class="mb-4 flex gap-1 rounded-xl bg-slate-200/70 p-1"><?= $tabLink('pages', 'Pages') . $tabLink('design', 'Design') ?></div>

      <?php if ($tab === 'pages'): ?>
        <h2 class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Pages</h2>
        <ul class="mb-2 space-y-1">
          <?php foreach ($pages as $p): $on = $p['id'] === $page['id']; ?>
            <li class="flex items-center rounded-lg <?= $on ? 'bg-accent/10' : 'bg-white' ?> border border-slate-200">
              <a class="flex-1 truncate px-3 py-2 text-sm <?= $on ? 'font-semibold text-accent' : '' ?>" href="<?= url($here(['page' => $p['id']])) ?>"><?= e($p['title']) ?><?= $p['published'] === null ? ' <span class="text-[10px] text-amber-600">new</span>' : '' ?></a>
              <?php if ($on && !$p['is_home']) echo $mini('page_up', '↑', 'Move page up') . $mini('page_down', '↓', 'Move page down') . $mini('page_delete', '✕', 'Delete page', 'del-form'); ?>
            </li>
          <?php endforeach ?>
        </ul>
        <form method="post" class="mb-5 flex gap-2"><?= csrf_field() ?><input type="hidden" name="do" value="page_add"><input class="input !py-1.5" name="title" maxlength="80" placeholder="New page name" required><button class="btn-ghost btn-sm shrink-0">Add page</button></form>
        <form method="post" id="del-form" data-confirm="Delete this page?"><?= csrf_field() ?></form>

        <form method="post" enctype="multipart/form-data" id="page-form">
          <?= csrf_field() ?>
          <button name="do" value="save" class="sr-only" tabindex="-1">Save</button>
          <div class="mb-3 rounded-xl border border-slate-200 bg-white p-3">
            <label class="mb-2 block"><span class="label">Page name</span><input class="input !py-1.5" name="page_title" value="<?= e($page['title']) ?>" maxlength="80" required></label>
            <?php if (!$page['is_home']): ?><label class="mb-2 block"><span class="label">Page address</span><input class="input !py-1.5" name="page_slug" value="<?= e($page['slug']) ?>" maxlength="60"></label><?php endif ?>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="in_nav" value="1"<?= $page['in_nav'] ? ' checked' : '' ?>> Show in the menu</label>
          </div>

          <h2 class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Sections on this page</h2>
          <?php foreach ($sections as $i => $s): [$label, $fields] = $types[$s['type']]; ?>
            <details class="mb-2 rounded-xl border border-slate-200 bg-white" data-section="<?= $page['id'] . '-' . $i ?>">
              <summary class="flex cursor-pointer items-center gap-1 px-3 py-2 text-sm font-semibold"><span class="flex-1 truncate"><?= e($label) ?> <span class="font-normal text-slate-400"><?= e($s['data']['title'] ?? '') ?></span></span>
                <?= $mini("up:$i", '↑', 'Move section up') . $mini("down:$i", '↓', 'Move section down') . $mini("remove:$i", '✕', 'Remove section') ?></summary>
              <div class="border-t border-slate-100 p-3">
                <input type="hidden" name="sec[<?= $i ?>][type]" value="<?= e($s['type']) ?>">
                <?php foreach ($fields as $key => [$name, $kind]): $value = $s['data'][$key] ?? ''; $field = "sec[$i][$key]"; ?>
                  <div class="mb-3"><span class="label"><?= e($name) ?></span>
                  <?php if ($kind === 'line'): ?><input class="input !py-1.5" name="<?= $field ?>" value="<?= e($value) ?>" maxlength="160">
                  <?php elseif ($kind === 'area'): ?><textarea class="input" name="<?= $field ?>" rows="4" maxlength="3000"><?= e($value) ?></textarea>
                  <?php elseif ($kind === 'image'): ?>
                    <input type="hidden" name="<?= $field ?>" value="<?= e($value) ?>"><?php if ($src = site_image((string)$value)): ?><img src="<?= e($src) ?>" alt="" class="mb-1 h-24 w-full rounded-lg object-cover"><button name="do" value="unphoto:<?= $i ?>:<?= $key ?>" class="text-xs font-semibold text-rose-600">Remove photo</button><?php endif ?>
                    <input class="input !py-1.5 text-xs" type="file" name="photo[<?= $i ?>][<?= $key ?>]" accept="image/jpeg,image/png,image/webp" data-upload>
                  <?php else: ?>
                    <div class="mb-1 grid grid-cols-3 gap-1.5"><?php foreach ((array)$value as $k => $p): if (!($src = site_image((string)$p))) continue; ?>
                      <span class="relative"><input type="hidden" name="<?= $field ?>[]" value="<?= e($p) ?>"><img src="<?= e($src) ?>" alt="" class="h-16 w-full rounded-lg object-cover"><button name="do" value="unphoto:<?= $i ?>:<?= $key ?>:<?= $k ?>" aria-label="Remove photo" class="absolute right-0.5 top-0.5 rounded-full bg-black/60 px-1.5 text-xs text-white">✕</button></span>
                    <?php endforeach ?></div>
                    <input class="input !py-1.5 text-xs" type="file" name="photos[<?= $i ?>]" accept="image/jpeg,image/png,image/webp" data-upload><p class="mt-1 text-[11px] text-slate-400">Add one photo at a time, up to 12.</p>
                  <?php endif ?></div>
                <?php endforeach ?>
                <?php if (in_array($s['type'], ['services', 'team', 'hours', 'contact', 'reviews', 'booking'], true)): ?><p class="text-[11px] text-slate-400">The content comes from your Bookie account and stays up to date by itself.</p><?php endif ?>
              </div>
            </details>
          <?php endforeach ?>
          <div class="mt-3 flex gap-2"><select class="input !py-1.5" name="new_type" aria-label="Kind of section"><?= options_html(array_map(fn ($t) => $t[0], $types), 'text') ?></select><button name="do" value="add" class="btn-ghost btn-sm shrink-0">Add section</button></div>
          <button name="do" value="save" class="btn-ghost mt-3 w-full">Save draft</button>
        </form>

      <?php else: ?>
        <form method="post" enctype="multipart/form-data" id="design-form" class="mb-5 space-y-4">
          <?= csrf_field() ?><input type="hidden" name="do" value="design">
          <fieldset class="rounded-xl border border-slate-200 bg-white p-3"><legend class="px-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Logo</legend>
            <?php if ($tenantLogo): ?><div class="mb-2 grid h-20 place-items-center rounded-lg bg-slate-100 p-2"><img src="<?= asset($tenantLogo) ?>" alt="Your logo" class="max-h-full max-w-full object-contain"></div><?php endif ?>
            <input class="input !py-1.5 text-xs" type="file" name="logo" accept="image/jpeg,image/png,image/webp" aria-label="Upload a logo">
            <p class="mt-1 text-[11px] text-slate-400">Any shape. It is trimmed and fitted for you.</p>
            <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="logo_plate" value="1"<?= !empty($set['logo_plate']) ? ' checked' : '' ?>> Put the logo on a white background</label></fieldset>
          <fieldset class="rounded-xl border border-slate-200 bg-white p-3"><legend class="px-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Colours and font</legend>
            <?php foreach (['accent' => ['Main colour', 'Buttons and highlights', site_templates()[$current]['accent']], 'dark' => ['Dark areas', 'Banners and footer', '#1a1a1a'], 'bg' => ['Page background', 'Behind the text', '#ffffff']] as $name => [$label, $hint, $fallback]): ?>
              <label class="mb-2 flex items-center gap-3"><input type="color" name="<?= $name ?>" value="<?= e($look[$name] ?? $fallback) ?>"<?= isset($look[$name]) ? ' data-used="1"' : '' ?> class="h-9 w-12 shrink-0 cursor-pointer rounded-lg border border-slate-200">
                <span class="text-sm"><b class="block"><?= $label ?></b><span class="text-[11px] text-slate-400"><?= $hint ?></span></span></label>
            <?php endforeach ?>
            <label class="block"><span class="label">Heading font</span><select class="input !py-1.5" name="font"><?= options_html(SITE_FONTS, $look['font'] ?? '') ?></select></label>
            <button type="submit" form="reset-look" class="mt-2 text-xs font-semibold text-accent">Use the template's own colours and font</button></fieldset>
          <fieldset class="rounded-xl border border-slate-200 bg-white p-3"><legend class="px-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Details</legend>
            <label class="mb-3 block"><span class="label">Footer line</span><input class="input !py-1.5" name="footer" maxlength="300" value="<?= e($set['footer'] ?? '') ?>"></label>
            <label class="mb-3 block"><span class="label">WhatsApp number</span><input class="input !py-1.5" name="whatsapp" maxlength="20" placeholder="+234 801 234 5678" value="<?= e($set['whatsapp'] ?? '') ?>"></label>
            <label class="mb-3 block"><span class="label">Instagram link</span><input class="input !py-1.5" type="url" name="instagram" placeholder="https://instagram.com/yourname" value="<?= e($set['instagram'] ?? '') ?>"></label>
            <label class="mb-3 block"><span class="label">Facebook link</span><input class="input !py-1.5" type="url" name="facebook" placeholder="https://facebook.com/yourpage" value="<?= e($set['facebook'] ?? '') ?>"></label>
            <label class="mb-3 block"><span class="label">Description for search engines</span><textarea class="input" name="meta_description" rows="2" maxlength="200"><?= e($set['meta_description'] ?? '') ?></textarea></label>
            <button class="btn-primary w-full">Save</button></fieldset>
        </form>
        <form method="post" id="reset-look"><?= csrf_field() ?><input type="hidden" name="do" value="design_reset"></form>
        <h2 class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Templates</h2>
        <p class="mb-2 text-xs text-slate-500">Look at any of them first. Installing one changes your draft only.</p>
        <div class="space-y-2">
          <?php foreach (site_templates() as $key => $tpl): $picture = template_preview_image($key); ?>
            <div class="overflow-hidden rounded-xl border bg-white <?= $current === $key ? 'border-accent ring-1 ring-accent' : 'border-slate-200' ?>">
              <?php if ($picture): ?><img src="<?= e($picture) ?>" alt="<?= e($tpl['label']) ?> template home page" loading="lazy" class="h-36 w-full object-cover object-top"><?php endif ?>
              <div class="p-3"><b class="block text-sm"><?= e($tpl['label']) ?><?= $current === $key ? ' (installed)' : '' ?></b><span class="text-xs text-slate-500"><?= e($tpl['about']) ?></span>
                <div class="mt-2 flex gap-2"><a class="btn-ghost btn-sm" href="<?= url("owner/template.php?site={$sf['id']}&t=$key") ?>">Preview</a>
                  <form method="post" data-confirm="Install <?= e($tpl['label']) ?>? The text on your draft pages is replaced. Your public website stays as it is until you publish."><?= csrf_field() ?><input type="hidden" name="do" value="template"><button name="template" value="<?= $key ?>" class="btn-primary btn-sm">Install</button></form></div></div></div>
          <?php endforeach ?>
        </div>
        <?php if ($live): ?><form method="post" class="mt-4" data-confirm="Take this website offline? Visitors will see a coming soon page until you publish again."><?= csrf_field() ?><button name="do" value="offline" class="text-xs font-semibold text-rose-600">Take website offline</button></form><?php endif ?>
      <?php endif ?>
    </div>

    <div class="min-h-[70vh] p-3 lg:min-h-0"><iframe id="preview" title="Preview of your website" class="mx-auto block h-full min-h-[70vh] w-full rounded-xl border border-slate-200 bg-white shadow-sm lg:min-h-0" src="<?= url("owner/preview.php?site={$sf['id']}&page={$page['id']}&edit=1") ?>"></iframe></div>
  </div>
</div>
<script type="application/json" id="editor-data"><?= json_encode(['types' => array_map(fn ($k) => [$k, $types[$k][0]], array_keys($types))], JSON_HEX_TAG) ?></script>
<script src="<?= asset('assets/js/editor.js') ?>?v=<?= filemtime(__DIR__ . '/../assets/js/editor.js') ?>"></script>
</body></html>
