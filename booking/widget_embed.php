<?php
require_once __DIR__ . '/../includes/bachs.php';
/* The booking steps. Used inside storefront pop-ups and on third-party sites. No login, no cookies. */
require __DIR__ . '/../includes/public.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/sites.php';
header_remove('X-Frame-Options');
security_headers('*');

$t = public_tenant(get('tenant'));
if (!$t) { http_response_code(404); exit('This booking page is not available.'); }
$tid = (int)$t['id'];
$sf = get('storefront') !== '' ? row('SELECT * FROM storefronts WHERE tenant_id = ? AND slug = ?', [$tid, get('storefront')]) : null;
$services = public_services($tid, $sf ? (int)$sf['id'] : null);
$fields = [];
foreach (rows('SELECT * FROM form_fields WHERE tenant_id = ? ORDER BY sort_order, id', [$tid]) as $f) $fields[(int)$f['form_id']][] = ['id' => (int)$f['id'], 'label' => $f['label'], 'type' => $f['type'], 'options' => array_values(array_filter(array_map('trim', explode(',', (string)$f['options'])))), 'required' => (bool)$f['required']];
$data = ['tenant' => $t['slug'], 'api' => url('api/'), 'timezone' => $t['timezone'], 'labels' => location_labels(),
    'today' => utc_to_local(now_utc(), $t['timezone'], 'Y-m-d'), 'maxDate' => gmdate('Y-m-d', time() + BOOK_AHEAD_DAYS * 86400),
    'pays' => bachs_ready($t), 'preselect' => get('service'),
    'services' => array_map(function ($s) use ($t, $fields, $tid) {
        return ['id' => (int)$s['id'], 'slug' => $s['slug'], 'name' => $s['name'], 'category' => $s['category'], 'minutes' => (int)$s['duration_minutes'], 'price' => (float)$s['price'],
            'priceLabel' => (float)$s['price'] > 0 ? money((float)$s['price'], $t['currency']) : 'Free', 'methods' => explode(',', $s['location_type']),
            'fields' => $fields[(int)$s['form_id']] ?? [], 'providers' => array_map(fn($p) => (int)$p['id'], providers_for($tid, [(int)$s['id']]))];
    }, $services),
    'providers' => array_column(rows('SELECT id, name FROM users WHERE tenant_id = ? AND is_active = 1', [$tid]), 'name', 'id'),
    'symbol' => bookie_currencies()[$t['currency']][0] ?? $t['currency']];
$hex = site_settings($sf ?? [])['accent'] ?? site_templates()[$sf['theme'] ?? '']['accent'] ?? '#0f766e';
$rgb = preg_match('/^#[0-9a-f]{6}$/i', $hex) ? implode(' ', array_map('hexdec', str_split(substr($hex, 1), 2))) : '15 118 110';
html_head('Book · ' . $t['name'], 'bg-white text-slate-800 font-sans');
?>
<style>:root{--accent: <?= $rgb ?>}</style>
<div id="widget" class="mx-auto max-w-lg p-5" aria-live="polite"><noscript>Please enable JavaScript to book online.</noscript></div>
<script id="data" type="application/json"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset('assets/js/widget.js') ?>"></script>
</body></html>
