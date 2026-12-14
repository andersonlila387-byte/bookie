<?php
require __DIR__ . '/../includes/staff.php';
if (is_post()) {
    try {
        if (post('action') === 'avatar') {
            if ($path = save_image('avatar')) q('UPDATE users SET avatar_url = ? WHERE id = ?', [$path, $uid]);
            flash('Picture updated.');
        } else {
            if (mb_strlen(post('name')) < 2) throw new RuntimeException('Enter your full name.');
            q('UPDATE users SET name = ?, phone = ? WHERE id = ?', [mb_substr(post('name'), 0, 120), mb_substr(post('phone'), 0, 40), $uid]);
            flash('Profile saved.');
        }
    } catch (RuntimeException $ex) { flash($ex->getMessage(), 'error'); }
    redirect('staff/profile.php');
}
app_start('staff', 'My Profile', 'Update your personal information and avatar');
?>
<div class="grid gap-5 lg:grid-cols-3">
  <form method="post" class="card p-5 lg:col-span-2"><?= csrf_field() ?><h3 class="card-title mb-4">Personal Information</h3>
    <?= field('Full name', 'name', 'text', $u['name'], 'required') . field('Email address', 'mail', 'email', $u['email'], 'disabled') . field('Phone number', 'phone', 'tel', (string)$u['phone'], 'placeholder="+234 800 000 0000"') ?>
    <p class="mb-4 text-xs text-slate-500">Role: <b><?= e($u['role']) ?></b><?= $u['position'] ? ' · ' . e($u['position']) : '' ?> at <?= e($u['tenant_name']) ?></p>
    <button class="btn-primary">Save Profile</button></form>
  <form method="post" enctype="multipart/form-data" class="card self-start p-5 text-center"><?= csrf_field() ?><input type="hidden" name="action" value="avatar"><h3 class="card-title mb-4">Profile Picture</h3>
    <?= $u['avatar_url'] ? '<img class="mx-auto h-24 w-24 rounded-full object-cover" alt="" src="' . asset($u['avatar_url']) . '">' : '<span class="mx-auto grid h-24 w-24 place-items-center rounded-full bg-slate-100 text-2xl font-bold text-slate-400">' . e(mb_substr($u['name'], 0, 1)) . '</span>' ?>
    <input class="input my-3" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required><p class="mb-3 text-xs text-slate-400">JPG, PNG or WebP. Max size 2MB.</p><button class="btn-ghost w-full">Upload New Picture</button></form>
</div>
<?php app_end();
