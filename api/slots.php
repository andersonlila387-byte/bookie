<?php
/* GET ?tenant=&services=1,2&provider=0&date=YYYY-MM-DD  ->  {slots:[{start,label}]} */
require __DIR__ . '/../includes/public.php';
api_run(get('tenant'), 'slots', 240, function (array $t) {
    $services = booking_services((int)$t['id'], explode(',', get('services')));
    $ids = array_map(fn($s) => (int)$s['id'], $services);
    $minutes = (int)array_sum(array_column($services, 'duration_minutes'));
    $providers = array_map(fn($p) => (int)$p['id'], providers_for((int)$t['id'], $ids));
    if ($want = (int)get('provider')) $providers = array_values(array_intersect($providers, [$want]));
    $slots = [];
    foreach (array_keys(open_slots((int)$t['id'], $providers, get('date'), $minutes)) as $s) $slots[] = ['start' => $s, 'label' => utc_to_local($s, $t['timezone'], 'g:i A')];
    return ['slots' => $slots, 'timezone' => $t['timezone']];
});
