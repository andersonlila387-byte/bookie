<?php
require __DIR__ . '/../includes/owner.php';
$logs = rows('SELECT l.*, u.name FROM system_logs l LEFT JOIN users u ON u.id = l.user_id WHERE l.tenant_id = ? ORDER BY l.id DESC LIMIT 300', [$tid]);
app_start('owner', 'Activity', 'Workspace history', '<input class="input !w-56" type="search" placeholder="Search…" data-filter="#log">');
echo '<section class="card overflow-x-auto" id="log"><table class="table"><thead><tr><th>When</th><th>Level</th><th>Event</th><th>By</th></tr></thead><tbody>';
foreach ($logs as $l) echo '<tr data-row><td class="whitespace-nowrap">' . e(utc_to_local($l['created_at'], $tz, 'M j, g:i A')) . '</td><td>' . status_badge($l['level']) . '</td><td>' . e($l['message']) . '</td><td>' . e($l['name'] ?? 'Client / system') . '</td></tr>';
echo '</tbody></table>' . ($logs ? '' : '<p class="empty">Nothing yet.</p>') . '</section>';
app_end();
