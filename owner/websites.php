<?php
/* The business's websites. Their pages and design are changed in the editor. */
require __DIR__ . '/../includes/owner.php';
require __DIR__ . '/../includes/public.php';
require __DIR__ . '/../includes/sites.php';

$industries = array_map(fn ($i) => $i['label'], bookie_industries());

if (is_post()) {
    try {
        $action = post('action');
        $sf = row('SELECT * FROM storefronts WHERE id = ? AND tenant_id = ?', [(int)post('id'), $tid]);
        if ($action === 'create') {
            if (!bookie_storefront_limit_check($pdo, $tid)['allowed']) throw new RuntimeException('You have reached the website limit.');
            if (post('name') === '') throw new RuntimeException('Enter a name.');
            $industry = isset($industries[post('industry')]) ? post('industry') : 'general';
            $id = create_storefront($tid, mb_substr(post('name'), 0, 120), $industry, bookie_industries()[$industry]['theme']);
            ensure_pages(row('SELECT * FROM storefronts WHERE id = ?', [$id]));
            flash('Website created. Add services to it under Services.');
            redirect("owner/editor.php?site=$id");
        }
        if (!$sf) throw new RuntimeException('Website not found.');
        if ($action === 'rename' && post('name') !== '') {
            q('UPDATE storefronts SET name = ? WHERE id = ? AND tenant_id = ?', [mb_substr(post('name'), 0, 120), $sf['id'], $tid]);
            flash('Renamed.');
        } elseif ($action === 'delete') {
            if ((int)val('SELECT COUNT(*) FROM storefronts WHERE tenant_id = ?', [$tid]) < 2) throw new RuntimeException('Keep at least one website.');
            q('DELETE FROM storefronts WHERE id = ? AND tenant_id = ?', [$sf['id'], $tid]);
            flash('Website deleted. Its services are unpublished until you give them a new category.');
        }
    } catch (RuntimeException $ex) { flash($ex->getMessage(), 'error'); }
    redirect('owner/websites.php');
}

$list = rows('SELECT * FROM storefronts WHERE tenant_id = ? ORDER BY sort_order, id', [$tid]);
$limit = bookie_storefront_limit_check($pdo, $tid);
app_start('owner', 'Websites', 'What your clients see');
?>
<div class="grid gap-5 lg:grid-cols-3">
  <div class="space-y-4 lg:col-span-2">
    <?php foreach ($list as $sf): $view = count($list) === 1 ? bookie_public_url($u['tenant_slug']) : bookie_storefront_url($u['tenant_slug'], $sf['slug']); ?>
      <section class="card p-5">
        <div class="flex flex-wrap items-center gap-3">
          <span class="h-12 w-12 shrink-0 rounded-xl" style="background:<?= site_templates()[template_key($sf['theme'])]['accent'] ?>"></span>
          <div class="mr-auto min-w-0"><h3 class="card-title truncate"><?= e($sf['name']) ?></h3><a class="break-all text-xs text-accent" href="<?= e($view) ?>" target="_blank" rel="noopener"><?= e($view) ?></a>
            <p class="text-xs text-slate-400"><?= e(site_templates()[template_key($sf['draft_theme'] ?: $sf['theme'])]['label']) ?> template · <?= site_is_live((int)$sf['id']) ? 'Public' : 'Not published yet' ?></p></div>
          <a class="btn-primary" href="<?= url('owner/editor.php?site=' . $sf['id']) ?>">Edit website</a>
        </div>
        <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
          <form method="post" class="mr-auto flex gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $sf['id'] ?>"><input class="input !w-48 !py-1.5" name="name" value="<?= e($sf['name']) ?>" maxlength="120" aria-label="Website name" required><button name="action" value="rename" class="btn-ghost btn-sm">Rename</button></form>
          <?php if (count($list) > 1): ?><form method="post" data-confirm="Delete this website and its pages?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $sf['id'] ?>"><button name="action" value="delete" class="btn-danger btn-sm">Delete</button></form><?php endif ?>
        </div>
      </section>
    <?php endforeach ?>
  </div>
  <?php if ($limit['allowed']): ?><form method="post" class="card-pad self-start"><?= csrf_field() ?><input type="hidden" name="action" value="create"><h3 class="card-title mb-3">New website</h3>
    <?= field('Name', 'name', 'text', '', 'required placeholder="Nailtech"') ?><label class="mb-4 block"><span class="label">Industry</span><select class="input" name="industry"><?= options_html($industries, 'general') ?></select></label>
    <button class="btn-primary">Create</button><p class="mt-2 text-xs text-slate-400"><?= $limit['used'] ?> / <?= $limit['limit'] ?> used</p></form><?php endif ?>
</div>
<?php app_end();
