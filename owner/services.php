<?php
require __DIR__ . '/../includes/owner.php';

if (is_post()) {
    $id = (int)post('id');
    if (post('action') === 'delete') {
        q('DELETE FROM services WHERE id = ? AND tenant_id = ?', [$id, $tid]);
        log_event('Service deleted', 'info', $tid);
        flash('Service deleted. Past bookings keep its name.');
    }
    redirect('owner/services.php');
}

$sfFilter = (int)get('storefront');
$storefronts = rows('SELECT id, name, slug FROM storefronts WHERE tenant_id = ? ORDER BY sort_order, name', [$tid]);
$services = rows("SELECT s.*, sc.name AS category, sc.storefront_id, GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR ', ') AS providers,
    (SELECT COUNT(*) FROM appointment_services x JOIN appointments a ON a.id = x.appointment_id AND a.status <> 'canceled' WHERE x.service_id = s.id) AS bookings
    FROM services s LEFT JOIN provider_services ps ON ps.service_id = s.id LEFT JOIN users u ON u.id = ps.provider_id AND u.tenant_id = s.tenant_id
    LEFT JOIN service_categories sc ON sc.id = s.category_id AND sc.tenant_id = s.tenant_id
    WHERE s.tenant_id = ? GROUP BY s.id ORDER BY sc.sort_order, sc.name, s.name", [$tid]);
$limit = bookie_storefront_limit_check($pdo, $tid);
$dir = bookie_public_url($u['tenant_slug']);
$paid = count(array_filter($services, fn($s) => $s['price'] > 0));

app_start('owner', 'Services', "Catalog · $currency · public landing links", '<a class="btn-ghost" href="' . e($dir) . '" target="_blank">Open landing page</a><a class="btn-primary" href="' . url('owner/service_edit.php') . '">+ New service</a>');
?>
<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
  <?= stat_card('Total services', count($services), 'On your landing page') . stat_card('Paid offerings', $paid, (count($services) - $paid) . ' free', 'text-accent')
    . stat_card('Need a provider', count(array_filter($services, fn($s) => !$s['providers'])), 'Unassigned services')
    . stat_card('All-time bookings', array_sum(array_column($services, 'bookings')), 'Across catalog') ?>
</div>
<section class="card mb-5 grid gap-5 p-5 lg:grid-cols-3">
  <div class="lg:col-span-2"><p class="text-[11px] font-bold uppercase tracking-wide text-accent">How public pages work</p><h2 class="font-bold">One storefront per shop · deep links per service</h2>
    <p class="mt-1 text-sm text-slate-500">Each <b>storefront</b> is its own themed booking page. Services belong to a category inside one storefront. Share a <b>service deep link</b> to open the right page with that service pre-selected.</p></div>
  <div><p class="label">All storefronts directory</p><div class="flex gap-2"><input class="input" readonly value="<?= e($dir) ?>" id="dirlink"><button class="btn-ghost" data-copy="#dirlink">Copy</button></div>
    <a class="btn-primary mt-2 w-full" href="<?= e($dir) ?>" target="_blank">Preview directory</a><a class="btn-ghost mt-2 w-full" href="<?= url('owner/websites.php') ?>">Manage storefronts</a></div>
</section>
<div class="mb-3 flex flex-wrap items-center gap-2 text-sm">
  <a class="btn-sm <?= !$sfFilter ? 'btn-dark' : 'btn-ghost' ?>" href="?">All storefronts</a>
  <?php foreach ($storefronts as $sf): ?><a class="btn-sm <?= $sfFilter === (int)$sf['id'] ? 'btn-dark' : 'btn-ghost' ?>" href="?storefront=<?= $sf['id'] ?>"><?= e($sf['name']) ?></a><?php endforeach ?>
  <?php if ($limit['allowed']): ?><a class="btn-ghost btn-sm" href="<?= url('owner/websites.php') ?>">+ New storefront</a><?php endif ?>
  <span class="text-xs text-slate-400"><?= $limit['used'] ?> / <?= $limit['limit'] ?> storefronts used</span>
  <input class="input ml-auto !w-64" type="search" placeholder="Search services…" data-filter="#catalog">
</div>
<div class="grid gap-4 md:grid-cols-2" id="catalog">
  <?php foreach ($services as $s): if ($sfFilter && $sfFilter !== (int)$s['storefront_id']) continue; $link = bookie_service_url($u['tenant_slug'], $s['slug']); ?>
  <article class="card" data-row>
    <div class="p-5"><div class="flex justify-between"><p class="text-[11px] font-bold uppercase tracking-wide text-accent"><?= e($s['category'] ?? 'Not published: no category') ?></p>
      <span class="badge-gray"><?= e(implode(' · ', array_map(fn($l) => location_labels()[$l] ?? $l, explode(',', $s['location_type'])))) ?></span></div>
      <h3 class="mt-1 font-bold"><?= e($s['name']) ?> <?= $s['is_active'] ? '' : '<span class="badge-red">hidden</span>' ?></h3>
      <p class="text-sm"><b><?= money((float)$s['price'], $currency) ?></b> <span class="text-slate-500">· <?= $s['duration_minutes'] ?> min · <?= (int)$s['bookings'] ?> bookings</span></p>
      <p class="text-xs text-slate-500"><?= e($s['providers'] ?: 'No provider assigned') ?></p></div>
    <div class="border-t border-slate-100 bg-slate-50 p-4">
      <div class="flex gap-2"><input class="input !text-xs" readonly value="<?= e($link) ?>" id="link<?= $s['id'] ?>" aria-label="Deep link"><button class="btn-ghost btn-sm" data-copy="#link<?= $s['id'] ?>">Copy link</button></div>
      <div class="mt-2 flex items-center gap-3 text-sm font-semibold"><a class="mr-auto text-accent" href="<?= e($link) ?>" target="_blank">Open deep link</a>
        <a href="<?= url('owner/service_edit.php?id=' . $s['id']) ?>">Edit</a>
        <form method="post" data-confirm="Delete <?= e($s['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="action" value="delete" class="text-rose-600">Delete</button></form></div>
    </div>
  </article>
  <?php endforeach ?>
</div>
<?php if (!$services) echo '<div class="card empty">No services yet. Add your first one.</div>'; app_end();
