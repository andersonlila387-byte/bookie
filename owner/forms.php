<?php
require __DIR__ . '/../includes/owner.php';

$id = (int)get('id');
if (is_post()) {
    $action = post('action');
    if ($action === 'create' && post('name') !== '') {
        $id = insert('forms', ['tenant_id' => $tid, 'name' => mb_substr(post('name'), 0, 120), 'created_at' => now_utc()]);
        flash('Form created. Add its questions.');
    } elseif (val('SELECT 1 FROM forms WHERE id = ? AND tenant_id = ?', [$id, $tid])) {
        if ($action === 'field' && post('label') !== '') {
            $type = in_array(post('type'), ['text', 'textarea', 'select', 'checkbox'], true) ? post('type') : 'text';
            insert('form_fields', ['tenant_id' => $tid, 'form_id' => $id, 'label' => mb_substr(post('label'), 0, 160), 'type' => $type,
                'options' => mb_substr(post('options'), 0, 500), 'required' => post('required') === '1' ? 1 : 0, 'sort_order' => time() % 100000000]);
        } elseif ($action === 'remove_field') {
            q('DELETE FROM form_fields WHERE id = ? AND form_id = ? AND tenant_id = ?', [(int)post('field_id'), $id, $tid]);
        } elseif ($action === 'delete') {
            q('DELETE FROM forms WHERE id = ? AND tenant_id = ?', [$id, $tid]);
            flash('Form deleted.');
            $id = 0;
        }
    }
    redirect('owner/forms.php' . ($id ? "?id=$id" : ''));
}

$forms = rows('SELECT f.*, (SELECT COUNT(*) FROM services s WHERE s.form_id = f.id) AS used FROM forms f WHERE tenant_id = ? ORDER BY name', [$tid]);
$form = row('SELECT * FROM forms WHERE id = ? AND tenant_id = ?', [$id, $tid]);
$fields = $form ? rows('SELECT * FROM form_fields WHERE form_id = ? ORDER BY sort_order, id', [$id]) : [];
app_start('owner', 'Intake forms', 'Questions clients answer while booking. Attach a form to a service.');
?>
<div class="grid gap-5 lg:grid-cols-3">
  <div class="space-y-5">
    <form method="post" action="?" class="card-pad"><?= csrf_field() ?><input type="hidden" name="action" value="create"><?= field('New form name', 'name', 'text', '', 'required') ?><button class="btn-primary">Create form</button></form>
    <div class="card divide-y divide-slate-100"><?php foreach ($forms as $f): ?><a class="block px-5 py-3 text-sm hover:bg-slate-50 <?= (int)$f['id'] === $id ? 'bg-accent/10 font-semibold' : '' ?>" href="?id=<?= $f['id'] ?>"><?= e($f['name']) ?><span class="block text-xs text-slate-400">used by <?= (int)$f['used'] ?> services</span></a><?php endforeach ?>
      <?php if (!$forms) echo '<p class="empty">No forms yet.</p>'; ?></div>
  </div>
  <?php if ($form): ?>
  <div class="space-y-5 lg:col-span-2">
    <section class="card"><div class="card-head"><h3 class="card-title"><?= e($form['name']) ?></h3>
        <form method="post" action="?id=<?= $id ?>" data-confirm="Delete this form?"><?= csrf_field() ?><button name="action" value="delete" class="btn-danger btn-sm">Delete form</button></form></div>
      <?php foreach ($fields as $f): ?><div class="flex items-center gap-3 border-b border-slate-100 px-5 py-3 text-sm"><span class="mr-auto"><?= e($f['label']) ?> <span class="text-xs text-slate-400"><?= e($f['type']) ?><?= $f['required'] ? ' · required' : '' ?><?= $f['options'] ? ' · ' . e($f['options']) : '' ?></span></span>
        <form method="post" action="?id=<?= $id ?>"><?= csrf_field() ?><input type="hidden" name="field_id" value="<?= $f['id'] ?>"><button name="action" value="remove_field" class="text-xs font-semibold text-rose-600">Remove</button></form></div><?php endforeach ?>
      <?php if (!$fields) echo '<p class="empty">No questions yet.</p>'; ?></section>
    <form method="post" action="?id=<?= $id ?>" class="card grid gap-x-4 p-5 sm:grid-cols-2"><?= csrf_field() ?><input type="hidden" name="action" value="field">
      <?= field('Question', 'label', 'text', '', 'required') ?><label class="mb-4"><span class="label">Answer type</span><select class="input" name="type"><?= options_html(['text' => 'Short text', 'textarea' => 'Long text', 'select' => 'Choice list', 'checkbox' => 'Yes / no'], 'text') ?></select></label>
      <?= field('Choices (comma separated, for choice lists)', 'options') ?><label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="required" value="1"> Required</label>
      <div><button class="btn-primary">Add question</button></div></form>
  </div>
  <?php endif ?>
</div>
<?php app_end();
