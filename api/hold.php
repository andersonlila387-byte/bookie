<?php
/* POST {tenant, services:[], provider, start, replace} -> reserves the slot for a few minutes. */
require __DIR__ . '/../includes/public.php';
$in = json_input();
api_run(str_in($in, 'tenant'), 'hold', 30, function (array $t) use ($in) {
    $services = booking_services((int)$t['id'], (array)($in['services'] ?? []));
    $ids = array_map(fn($s) => (int)$s['id'], $services);
    $providers = array_map(fn($p) => (int)$p['id'], providers_for((int)$t['id'], $ids));
    if ($want = (int)str_in($in, 'provider')) $providers = array_values(array_intersect($providers, [$want]));
    $hold = hold_slot((int)$t['id'], $providers, str_in($in, 'start'), (int)array_sum(array_column($services, 'duration_minutes')), str_in($in, 'replace'));
    return ['token' => $hold['token'], 'provider' => $hold['provider_id'], 'providerName' => val('SELECT name FROM users WHERE id = ?', [$hold['provider_id']]), 'minutes' => HOLD_MINUTES];
});
