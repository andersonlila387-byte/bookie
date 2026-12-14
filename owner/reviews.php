<?php
/* Reviews left by clients. They can be hidden from the website, never edited. */
require __DIR__ . '/../includes/owner.php';

if (is_post()) {
    q('UPDATE reviews SET is_visible = 1 - is_visible WHERE id = ? AND tenant_id = ?', [(int)post('id'), $tid]);
    flash('Updated.');
    redirect('owner/reviews.php');
}
$list = rows('SELECT r.*, a.service_names FROM reviews r LEFT JOIN appointments a ON a.id = r.appointment_id WHERE r.tenant_id = ? ORDER BY r.id DESC LIMIT 500', [$tid]);
$average = $list ? array_sum(array_column($list, 'rating')) / count($list) : 0;
app_start('owner', 'Reviews', $list ? number_format($average, 1) . ' out of 5 from ' . count($list) . (count($list) === 1 ? ' review' : ' reviews') : 'What clients say after their visit');
?>
<div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
  <?php foreach ($list as $r): ?><section class="card p-5"><p class="text-amber-600"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></p>
    <p class="my-2 text-sm"><?= e($r['comment']) ?></p><p class="text-xs text-slate-400"><b class="text-slate-600"><?= e($r['name']) ?></b> · <?= e($r['service_names']) ?></p>
    <form method="post" class="mt-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-ghost btn-sm"><?= $r['is_visible'] ? 'Hide from website' : 'Show on website' ?></button></form></section><?php endforeach ?>
</div>
<?php if (!$list) echo '<div class="card empty">No reviews yet. Clients are invited to leave one after a completed visit.</div>'; ?>
<?php app_end();
