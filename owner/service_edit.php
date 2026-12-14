<?php
require __DIR__ . '/../includes/owner.php';

$id = (int)get('id');
$s = $id ? row('SELECT * FROM services WHERE id = ? AND tenant_id = ?', [$id, $tid]) : null;
if ($id && !$s) redirect('owner/services.php');
$categories = rows('SELECT c.id, c.name, sf.name AS storefront FROM service_categories c JOIN storefronts sf ON sf.id = c.storefront_id WHERE c.tenant_id = ? ORDER BY sf.name, c.sort_order, c.name', [$tid]);
$storefronts = rows('SELECT id, name FROM storefronts WHERE tenant_id = ? ORDER BY name', [$tid]);

if (is_post()) {
    try {
        $name = mb_substr(post('name'), 0, 120);
        $minutes = (int)post('duration');
        if ($name === '' || $minutes < 5 || $minutes > 600) throw new RuntimeException('Enter a name and a duration between 5 and 600 minutes.');
        $category = (int)post('category_id');
        if (post('new_category') !== '') {
            $sf = (int)post('storefront_id');
            if (!val('SELECT 1 FROM storefronts WHERE id = ? AND tenant_id = ?', [$sf, $tid])) throw new RuntimeException('Create a storefront first, under Websites.');
            $category = insert('service_categories', ['tenant_id' => $tid, 'storefront_id' => $sf, 'name' => mb_substr(post('new_category'), 0, 100)]);
        }
        if (!val('SELECT 1 FROM service_categories WHERE id = ? AND tenant_id = ?', [$category, $tid])) throw new RuntimeException('Choose a category.');
        $form = (int)post('form_id');
        $form = $form && val('SELECT 1 FROM forms WHERE id = ? AND tenant_id = ?', [$form, $tid]) ? $form : null;
        $locations = array_values(array_intersect(array_keys(location_labels()), post_list('locations'))) ?: ['in_person'];
        $image = save_image('image') ?? ($s['image_url'] ?? null);
        $data = [$category, $form, $name, post('description'), $image, $minutes, max(0, round((float)post('price'), 2)), implode(',', $locations), post('is_active') === '1' ? 1 : 0];
        if ($s) {
            q('UPDATE services SET category_id=?, form_id=?, name=?, description=?, image_url=?, duration_minutes=?, price=?, location_type=?, is_active=? WHERE id=? AND tenant_id=?', [...$data, $id, $tid]);
        } else {
            $id = insert('services', array_combine(['category_id', 'form_id', 'name', 'description', 'image_url', 'duration_minutes', 'price', 'location_type', 'is_active'], $data)
                + ['tenant_id' => $tid, 'slug' => unique_slug('services', $name, $tid)]);
        }
        q('DELETE FROM provider_services WHERE service_id = ?', [$id]);
        foreach (post_list('providers') as $pid) {
            if (val('SELECT 1 FROM users WHERE id = ? AND tenant_id = ?', [(int)$pid, $tid])) q('INSERT IGNORE INTO provider_services (provider_id, service_id) VALUES (?,?)', [(int)$pid, $id]);
        }
        log_event("Service saved: $name", 'info', $tid);
        flash('Service saved.');
        redirect('owner/services.php');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'error');
        redirect('owner/service_edit.php' . ($id ? "?id=$id" : ''));
    }
}

$providers = rows('SELECT u.id, u.name, ps.service_id FROM users u LEFT JOIN provider_services ps ON ps.provider_id = u.id AND ps.service_id = ? WHERE u.tenant_id = ? AND u.is_active = 1 ORDER BY u.name', [$id, $tid]);
$forms = [0 => 'No intake form'] + array_column(rows('SELECT id, name FROM forms WHERE tenant_id = ? ORDER BY name', [$tid]), 'name', 'id');
$catOptions = [0 => 'Choose…'];
foreach ($categories as $c) $catOptions[$c['id']] = "{$c['storefront']} › {$c['name']}";
$chosen = explode(',', $s['location_type'] ?? 'in_person');

app_start('owner', $s ? 'Edit service' : 'New service', 'Duration and price drive the booking engine', '<a class="btn-ghost" href="' . url('owner/services.php') . '">Back</a>');
?>
<form method="post" enctype="multipart/form-data" class="card grid max-w-3xl gap-x-4 p-6 sm:grid-cols-2"><?= csrf_field() ?>
  <?= field('Service name', 'name', 'text', $s['name'] ?? '', 'required maxlength="120"') ?>
  <label class="mb-4"><span class="label">Category</span><select class="input" name="category_id"><?= options_html($catOptions, (string)($s['category_id'] ?? 0)) ?></select></label>
  <?= field('…or new category', 'new_category') ?>
  <label class="mb-4"><span class="label">in storefront</span><select class="input" name="storefront_id"><?= options_html(array_column($storefronts, 'name', 'id'), '') ?></select></label>
  <?= field('Duration (minutes)', 'duration', 'number', (string)($s['duration_minutes'] ?? 30), 'min="5" max="600" step="5" required') . field("Price ($currency)", 'price', 'number', (string)($s['price'] ?? 0), 'min="0" step="0.01" required') ?>
  <label class="mb-4 sm:col-span-2"><span class="label">Description</span><textarea class="input" name="description" rows="3"><?= e($s['description'] ?? '') ?></textarea></label>
  <fieldset class="mb-4"><legend class="label">Meeting methods</legend><?php foreach (location_labels() as $k => $label): ?><label class="flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="locations[]" value="<?= $k ?>" <?= in_array($k, $chosen, true) ? 'checked' : '' ?>> <?= $label ?></label><?php endforeach ?></fieldset>
  <fieldset class="mb-4"><legend class="label">Providers</legend><?php foreach ($providers as $p): ?><label class="flex items-center gap-2 text-sm"><input type="checkbox" class="check" name="providers[]" value="<?= $p['id'] ?>" <?= $p['service_id'] || !$s ? 'checked' : '' ?>> <?= e($p['name']) ?></label><?php endforeach ?></fieldset>
  <label class="mb-4"><span class="label">Intake form</span><select class="input" name="form_id"><?= options_html($forms, (string)($s['form_id'] ?? 0)) ?></select></label>
  <label class="mb-4"><span class="label">Image (optional)</span><input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
  <label class="mb-4 flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" class="check" name="is_active" value="1" <?= ($s['is_active'] ?? 1) ? 'checked' : '' ?>> Visible to clients</label>
  <div class="sm:col-span-2"><button class="btn-primary">Save service</button></div>
</form>
<?php app_end();
