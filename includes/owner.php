<?php
/* Common start of every owner page. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/scheduling.php';
require __DIR__ . '/team.php';
require __DIR__ . '/catalog.php';
$u = require_role('owner');
if (!$u['onboarded']) redirect('onboarding/');
$tid = (int)$u['tenant_id'];
$pdo = db();
$tz = $u['tenant_timezone'];
$currency = $u['currency'];
