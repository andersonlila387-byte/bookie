<?php
/* Common start of every staff page (owners may use them for their own schedule). */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/scheduling.php';
require __DIR__ . '/team.php';
$u = require_role('staff', 'owner');
$tid = (int)$u['tenant_id'];
$uid = (int)$u['id'];
$tz = $u['timezone'] ?: $u['tenant_timezone'];
