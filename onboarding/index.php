<?php
/* Setup wizard, full screen: the steps down the side, one plain form per step. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/catalog.php';
require __DIR__ . '/../includes/team.php';
require __DIR__ . '/../includes/scheduling.php';
require __DIR__ . '/../includes/public.php';
require __DIR__ . '/../includes/sites.php';

$u = require_role('owner');
$tid = (int)$u['tenant_id'];
if ($u['onboarded']) redirect('owner/');
$tenant = row('SELECT * FROM tenants WHERE id = ?', [$tid]);
// live check of a web address while the owner types it
if (get('check') !== '') {
    $want = strtolower(get('check'));
    json_out(['ok' => valid_tenant_slug($want) && tenant_slug_free($want, $tid)]);
}
$industries = bookie_industries();
$industry = isset($industries[$tenant['industry']]) ? $tenant['industry'] : 'general';
$custom = $tenant['industry_label'] !== null;   // the owner typed their own kind of business
$preset = $custom ? [] : $industries[$industry]['menu'];
$hasServices = (bool)val('SELECT 1 FROM services WHERE tenant_id = ?', [$tid]);
$step = max(1, min(4, (int)get('step', '1')));
if ($step > 2 && !$hasServices) redirect('onboarding/?step=2');   // nothing to book yet

if (is_post()) {
    $again = 'onboarding/?step=' . $step;
    if ($step === 1) {
        $name = mb_substr(post('name'), 0, 120);
        if (mb_strlen($name) < 2) { flash('Enter your business name.', 'error'); redirect($again); }
        $country = isset(bookie_countries()[post('country')]) ? post('country') : 'NG';
        $currency = isset(bookie_currencies()[post('currency')]) ? post('currency') : bookie_countries()[$country][1];
        $tz = valid_timezone(post('timezone')) ? post('timezone') : bookie_countries()[$country][3];
        if ($problem = change_tenant_slug($tid, post('slug') ?: $tenant['slug'])) { flash($problem, 'error'); redirect($again); }
        try { $logo = save_image('logo', 8388608, null, 600, true); }
        catch (RuntimeException $ex) { flash($ex->getMessage(), 'error'); redirect($again); }
        q('UPDATE tenants SET name = ?, country = ?, currency = ?, timezone = ?, logo_url = COALESCE(?, logo_url) WHERE id = ?', [$name, $country, $currency, $tz, $logo, $tid]);
    } elseif ($step === 2) {
        if (post('action') === 'pick') {
            $other = post('industry') === 'other';
            q('UPDATE tenants SET industry = ?, industry_label = ? WHERE id = ?', [$other || !isset($industries[post('industry')]) ? 'general' : post('industry'), $other ? '' : null, $tid]);
            redirect($again);
        }
        $menu = [];
        $prices = post_list('price');
        $keep = post_list('keep');
        $i = 0;
        foreach ($preset as $category => $services) {
            foreach ($services as [$name, $minutes, $price]) {
                if (isset($keep[$i])) $menu[$category][] = [$name, $minutes, max(0, (float)($prices[$i] ?? 0))];
                $i++;
            }
        }
        // services the owner added themselves
        $minutesList = post_list('own_minutes');
        $priceList = post_list('own_price');
        foreach (post_list('own_name') as $n => $name) {
            $name = is_string($name) ? mb_substr(trim($name), 0, 120) : '';
            if ($name !== '') $menu['Services'][] = [$name, min(600, max(5, (int)($minutesList[$n] ?? 30))), max(0, (float)($priceList[$n] ?? 0))];
        }
        if ($custom) {
            $label = mb_substr(post('industry_label'), 0, 80);
            if ($label === '') { flash('Say what kind of business you run.', 'error'); redirect($again); }
            q('UPDATE tenants SET industry_label = ? WHERE id = ?', [$label, $tid]);
        }
        if (!$menu) { flash('Add or keep at least one service.', 'error'); redirect($again); }
        // coming back to this step replaces the earlier list; nothing can have been booked before going live
        if (!val('SELECT 1 FROM appointments WHERE tenant_id = ?', [$tid])) {
            db()->beginTransaction();
            foreach (['services', 'service_categories', 'storefronts'] as $table) q("DELETE FROM $table WHERE tenant_id = ?", [$tid]);
            $info = $industries[$industry];
            $sf = create_storefront($tid, $tenant['name'], $industry, $info['theme']);
            $providers = array_column(rows('SELECT id FROM users WHERE tenant_id = ? AND is_provider = 1', [$tid]), 'id');
            // prices on this screen are already in the business currency
            import_menu($tid, $sf, $menu, 'NGN', $providers);
            db()->commit();
        }
    } elseif ($step === 3) {
        $take = post('take') === '1';
        q('UPDATE users SET is_provider = ? WHERE id = ?', [$take ? 1 : 0, $u['id']]);
        save_hours($tid, (int)$u['id'], $take ? hours_from_post() : []);
        if ($take) q('INSERT IGNORE INTO provider_services (provider_id, service_id) SELECT ?, id FROM services WHERE tenant_id = ?', [$u['id'], $tid]);
        if (post('staff_email') !== '') {
            if ($err = invite_member($tid, post('staff_name'), post('staff_email'), 'staff')) { flash($err, 'error'); redirect($again); }
            $new = (int)val('SELECT id FROM users WHERE tenant_id = ? AND email = ?', [$tid, strtolower(post('staff_email'))]);
            q('INSERT IGNORE INTO provider_services (provider_id, service_id) SELECT ?, id FROM services WHERE tenant_id = ?', [$new, $tid]);
            save_hours($tid, $new, hours_from_post());
        }
    } else {
        $theme = template_key(post('theme'));
        foreach (rows('SELECT * FROM storefronts WHERE tenant_id = ?', [$tid]) as $sf) install_template($sf, $theme);
        q('UPDATE tenants SET onboarded = 1 WHERE id = ?', [$tid]);
        log_event('Workspace set up', 'info', $tid);
        redirect('owner/editor.php?welcome=1');
    }
    redirect('onboarding/?step=' . ($step + 1));
}

$currency = $tenant['currency'];
$symbol = bookie_currencies()[$currency][0];
$rate = bookie_currencies()[$currency][1] / 1550;   // menu prices are written in naira
$saved = array_column(rows('SELECT name, price FROM services WHERE tenant_id = ?', [$tid]), 'price', 'name');
$team = rows('SELECT email FROM users WHERE tenant_id = ? AND id <> ?', [$tid, $u['id']]);
$ownHours = hours_of((int)$u['id']) ?: array_fill_keys([1, 2, 3, 4, 5], ['09:00', '17:00']);
$theme = template_key((string)val('SELECT COALESCE(draft_theme, theme) FROM storefronts WHERE tenant_id = ?', [$tid]) ?: $industries[$industry]['theme']);
$siteId = (int)val('SELECT id FROM storefronts WHERE tenant_id = ? ORDER BY sort_order, id LIMIT 1', [$tid]);
// services already saved that are not in the suggested list, then a few empty rows
$offered = [];
foreach ($preset as $services) foreach ($services as [$name]) $offered[$name] = true;
$own = $step === 2 ? array_values(array_filter(rows('SELECT name, duration_minutes, price FROM services WHERE tenant_id = ? ORDER BY id', [$tid]), fn ($s) => !isset($offered[$s['name']]))) : [];
for ($n = $custom ? 3 : 1; $n > 0; $n--) $own[] = ['name' => '', 'duration_minutes' => 30, 'price' => ''];

// side panel label, then the heading and line above the form
$steps = [1 => ['Business profile', 'Name, logo and region', 'Business profile', 'Tell us about your business. Clients will see the name and logo.'],
          2 => ['Services', 'What clients can book', 'Services and prices', 'Untick what you do not offer and set your prices.'],
          3 => ['Availability', 'Hours and team', 'Working hours', 'When can clients book you?'],
          4 => ['Template', 'Your website', 'Choose your website template', 'It installs a ready website with home, about, services, gallery, team, contact and booking pages. Nobody sees it until you publish.']];
$next = [1 => 'Continue', 2 => 'Continue', 3 => 'Continue', 4 => 'Install and open editor'];
$group = fn (string $title) => '<h2 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-slate-900">' . $title . '</h2>';
$logout = fn (string $class) => '<form method="post" action="' . url('logout.php') . '">' . csrf_field() . '<button class="' . $class . '">Log out</button></form>';

html_head('Set up · Bookie', 'bg-white font-sans text-slate-800');
?>
<main class="onboard auth-screen grid lg:grid-cols-[21rem_minmax(0,1fr)]">
  <aside class="relative hidden overflow-y-auto bg-gradient-to-br from-brand-700 via-brand-800 to-brand-900 p-8 text-white lg:flex lg:flex-col">
    <span class="flex items-center gap-2.5"><?= bookie_logo(true, 'h-10 w-10') ?></span>
    <h2 class="mt-10 text-2xl font-bold">Set up your workspace</h2>
    <p class="mt-1 text-sm text-brand-100">Four short steps and you are live.</p>
    <ol class="mt-8 space-y-1">
      <?php foreach ($steps as $n => [$label, $about]): $done = $n < $step; $here = $n === $step; ?>
        <li><<?= $done ? 'a href="' . url("onboarding/?step=$n") . '"' : 'div' . ($here ? ' aria-current="step"' : '') ?> class="flex items-center gap-3 rounded-xl px-3 py-3 <?= $here ? 'bg-white/10' : ($done ? 'hover:bg-white/5' : '') ?>">
          <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-bold <?= $done ? 'bg-white text-brand-800' : ($here ? 'border-2 border-white' : 'border border-white/30 text-white/60') ?>"><?= $done ? icon('check', 'h-4 w-4') : $n ?></span>
          <span class="<?= $done || $here ? '' : 'text-white/60' ?>"><b class="block text-sm"><?= $label ?></b><span class="block text-xs <?= $here ? 'text-brand-100' : 'text-white/60' ?>"><?= $about ?></span></span>
        </<?= $done ? 'a' : 'div' ?>></li>
      <?php endforeach ?>
    </ol>
    <div class="mt-auto pt-6 text-xs text-brand-100"><p class="truncate">Signed in as <?= e($u['email']) ?></p><?= $logout('mt-1 font-semibold text-white underline') ?></div>
  </aside>

  <form method="post" enctype="multipart/form-data" class="flex min-h-0 flex-col" id="step-form">
    <?= csrf_field() ?>
    <div class="flex items-center justify-between px-5 pt-4 lg:hidden"><span class="flex items-center gap-2.5"><?= bookie_logo() ?></span><button form="logout" class="btn-ghost btn-sm">Log out</button></div>
    <div class="px-5 pt-3 lg:hidden"><div class="grid grid-cols-4 gap-1.5" aria-hidden="true"><?php for ($n = 1; $n <= 4; $n++) echo '<span class="h-1 rounded-full ' . ($n <= $step ? 'bg-accent' : 'bg-slate-200') . '"></span>'; ?></div></div>

    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto px-5 sm:px-10">
      <div class="mx-auto my-auto w-full max-w-2xl py-5">
        <p class="text-xs font-semibold uppercase tracking-widest text-accent">Step <?= $step ?> of 4</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900"><?= e($steps[$step][2]) ?></h1>
        <p class="mb-5 text-sm text-slate-500"><?= e($steps[$step][3]) ?></p>
        <?= flash_html() ?>

        <?php if ($step === 1): ?>
          <?= $group('Business details') ?>
          <div class="mb-4 flex items-center gap-4">
            <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 text-slate-400" data-logo-box>
              <?= $tenant['logo_url'] ? '<img src="' . asset($tenant['logo_url']) . '" alt="" class="h-full w-full object-contain">' : icon('camera', 'h-6 w-6') ?></span>
            <div><label class="btn-ghost btn-sm cursor-pointer">Upload logo<input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only" data-logo></label>
              <p class="mt-1 text-xs text-slate-400">Optional. PNG, JPG or WebP. Any shape: it is fitted for you.</p></div>
          </div>
          <?= field('Business name', 'name', 'text', $tenant['name'], 'required minlength="2" maxlength="120"') ?>
          <?php [$scheme, $port, $folder] = base_parts(); $root = root_domain(); ?>
          <label class="mb-4 block"><span class="label">Your web address</span>
            <span class="flex items-center gap-2"><?php if ($root === '') echo '<span class="shrink-0 text-sm text-slate-400">' . e(rtrim(app_config()['base_url'], '/')) . '/booking/tenant/</span>'; ?>
              <input class="input" name="slug" value="<?= e($tenant['slug']) ?>" required minlength="3" maxlength="63" pattern="[a-z0-9][a-z0-9\-]*[a-z0-9]" autocapitalize="none" spellcheck="false" data-slug data-check="<?= url('onboarding/') ?>">
              <?php if ($root !== '') echo '<span class="shrink-0 text-sm text-slate-500">.' . e($root . $port) . '</span>'; ?></span>
            <span class="mt-1 block text-xs text-slate-400" data-slug-state aria-live="polite">This is the link you send to clients. Small letters, numbers and hyphens.</span></label>
          <?= $group('Region') ?>
          <div class="grid gap-x-4 sm:grid-cols-2">
            <label class="mb-4 block"><span class="label">Country</span><select class="input" name="country" data-country><?= options_html(array_map(fn($c) => $c[0], bookie_countries()), $tenant['country']) ?></select></label>
            <label class="mb-4 block"><span class="label">Currency</span><select class="input" name="currency" data-currency><?php foreach (bookie_currencies() as $code => [$sym]) echo '<option value="' . $code . '"' . ($code === $currency ? ' selected' : '') . ">$code ($sym)</option>"; ?></select></label>
          </div>
          <label class="block"><span class="label">Time zone</span><select class="input" name="timezone" data-timezone><?= options_html(array_combine(timezone_identifiers_list(), timezone_identifiers_list()), $tenant['timezone']) ?></select></label>

        <?php elseif ($step === 2): ?>
          <label class="mb-4 block sm:max-w-xs"><span class="label">Type of business</span><select class="input" name="industry" data-industry><?= options_html(array_map(fn($x) => $x['label'], $industries) + ['other' => 'Something else (type your own)'], $custom ? 'other' : $industry) ?></select></label>
          <?php if ($custom) echo field('What kind of business is it?', 'industry_label', 'text', (string)$tenant['industry_label'], 'required maxlength="80" placeholder="e.g. Dog grooming"') ?>
          <?php if ($preset): ?>
          <div class="overflow-hidden rounded-xl border border-slate-200">
            <table class="w-full text-sm"><thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-500"><tr><th class="px-4 py-2 font-semibold">Service</th><th class="px-2 py-2 font-semibold">Duration</th><th class="px-4 py-2 text-right font-semibold">Price (<?= e($symbol) ?>)</th></tr></thead>
              <tbody class="divide-y divide-slate-100">
              <?php $i = 0; foreach ($preset as $category => $services): foreach ($services as [$name, $minutes, $price]): ?>
                <tr><td class="px-4 py-1.5"><label class="flex items-center gap-2.5"><input type="checkbox" class="check" name="keep[<?= $i ?>]" value="1"<?= !$saved || isset($saved[$name]) ? ' checked' : '' ?>>
                      <span class="font-medium text-slate-900"><?= e($name) ?><span class="block text-[11px] font-normal text-slate-400"><?= e($category) ?></span></span></label></td>
                  <td class="whitespace-nowrap px-2 py-1.5 text-slate-500"><?= $minutes ?> min</td>
                  <td class="px-4 py-1.5 text-right"><input class="input ml-auto !w-28 text-right" type="number" min="0" step="0.01" name="price[<?= $i ?>]" value="<?= isset($saved[$name]) ? (float)$saved[$name] : round($price * $rate) ?>" aria-label="Price of <?= e($name) ?>"></td></tr>
              <?php $i++; endforeach; endforeach ?>
              </tbody></table>
          </div>
          <?php endif ?>
          <h2 class="mb-1 mt-5 text-sm font-bold text-slate-900"><?= $custom ? 'Your services' : 'Add your own services' ?></h2>
          <p class="mb-2 text-xs text-slate-500">Name, minutes and price. Leave a row empty to skip it.</p>
          <div class="space-y-2" data-own>
            <?php foreach ($own as $row): ?>
              <div class="grid grid-cols-[minmax(0,1fr)_5rem_7rem] gap-2" data-own-row>
                <input class="input" name="own_name[]" maxlength="120" placeholder="Service name" aria-label="Service name" value="<?= e($row['name']) ?>">
                <input class="input" type="number" name="own_minutes[]" min="5" max="600" step="5" aria-label="Minutes" value="<?= (int)$row['duration_minutes'] ?>">
                <input class="input text-right" type="number" name="own_price[]" min="0" step="0.01" placeholder="Price <?= e($symbol) ?>" aria-label="Price" value="<?= $row['price'] === '' ? '' : (float)$row['price'] ?>"></div>
            <?php endforeach ?>
          </div>
          <button type="button" class="btn-ghost btn-sm mt-2" data-add-service>Add another service</button>

        <?php elseif ($step === 3): ?>
          <label class="mb-2 flex items-center gap-2.5 text-sm font-semibold"><input type="checkbox" class="check" name="take" value="1" checked> I take appointments myself</label>
          <div class="hours rounded-xl border border-slate-200"><?= hours_fields($ownHours) ?></div>
          <div class="mt-4"><?= $group('Invite a team member <span class="font-normal text-slate-400">(optional, same hours)</span>') ?></div>
          <?php if ($team) echo '<p class="mb-2 text-xs text-slate-500">Already invited: ' . e(implode(', ', array_column($team, 'email'))) . '</p>'; ?>
          <div class="grid gap-x-4 sm:grid-cols-2"><?= field('Name', 'staff_name', 'text', '', 'maxlength="120" placeholder="Jane Doe"') . field('Email', 'staff_email', 'email', '', 'maxlength="190" placeholder="jane@example.com"') ?></div>

        <?php else: ?>
          <div class="grid gap-3 sm:grid-cols-2">
            <?php foreach (site_templates() as $key => $tpl): $picture = template_preview_image($key); ?>
              <div class="overflow-hidden rounded-xl border border-slate-200 has-[:checked]:border-accent has-[:checked]:ring-2 has-[:checked]:ring-accent">
                <label class="block cursor-pointer">
                  <?php if ($picture): ?><img src="<?= e($picture) ?>" alt="<?= e($tpl['label']) ?> template home page" loading="lazy" class="h-44 w-full object-cover object-top">
                  <?php else: ?><span class="block h-44" style="background:<?= e($tpl['accent']) ?>"></span><?php endif ?>
                  <span class="flex items-center gap-2 px-3 pt-3"><input type="radio" name="theme" value="<?= $key ?>"<?= $theme === $key ? ' checked' : '' ?>><span class="font-semibold text-slate-900"><?= e($tpl['label']) ?></span></span>
                  <span class="block px-3 pt-1 text-xs text-slate-500"><?= e($tpl['about']) ?></span></label>
                <a class="block px-3 pb-3 pt-2 text-xs font-semibold text-accent" href="<?= url("owner/template.php?site=$siteId&t=$key") ?>">See the full preview →</a></div>
            <?php endforeach ?>
          </div>
        <?php endif ?>
      </div>
    </div>

    <div class="border-t border-slate-200 px-5 py-3 sm:px-10">
      <div class="mx-auto flex w-full max-w-2xl items-center justify-between gap-3">
        <?= $step > 1 ? '<a class="btn-ghost" href="' . url('onboarding/?step=' . ($step - 1)) . '">Back</a>' : '<span></span>' ?>
        <button class="btn-primary min-w-[11rem]"><?= $next[$step] ?></button>
      </div>
    </div>
  </form>
</main>
<form method="post" action="<?= url('logout.php') ?>" id="logout"><?= csrf_field() ?></form>
<script defer src="<?= asset('assets/js/onboarding.js') ?>"></script>
</body></html>
