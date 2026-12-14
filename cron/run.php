<?php
/* Run every 5 minutes: C:\xampp\php\php.exe C:\xampp\htdocs\bookie\cron\run.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/scheduling.php';
$now = now_utc();
$ago = fn(string $rel) => gmdate('Y-m-d H:i:s', strtotime($rel));

$holds = q('DELETE FROM slot_holds WHERE expires_at < ?', [$now])->rowCount();
$expired = q("UPDATE appointments SET status = 'canceled' WHERE status = 'pending' AND payment_status = 'unpaid' AND expires_at < ?", [$now])->rowCount();
$done = q("UPDATE appointments SET status = 'completed' WHERE status = 'confirmed' AND end_at < ?", [$ago('-2 hours')])->rowCount();

$reminders = 0;
foreach (rows("SELECT a.*, t.name AS business, t.timezone FROM appointments a JOIN tenants t ON t.id = a.tenant_id
               WHERE a.status = 'confirmed' AND a.reminder_sent_at IS NULL AND a.start_at > ? AND a.start_at < ? AND t.status = 'active'", [$now, $ago('+24 hours')]) as $a) {
    // claim first so two overlapping runs cannot both send
    if (!q('UPDATE appointments SET reminder_sent_at = ? WHERE id = ? AND reminder_sent_at IS NULL', [$now, $a['id']])->rowCount()) continue;
    $when = utc_to_local($a['start_at'], $a['timezone']);
    $title = "Reminder: {$a['service_names']} at {$a['business']}";
    send_mail($a['client_email'], $title, mail_template($title, '<p>' . e($when) . '</p>', 'Manage booking', bookie_manage_url($a)), (int)$a['tenant_id']);
    if ($a['client_phone']) send_sms($a['client_phone'], "$title, $when", (int)$a['tenant_id']);
    $reminders++;
}

$asked = 0;
foreach (rows("SELECT a.*, t.name AS business FROM appointments a JOIN tenants t ON t.id = a.tenant_id
               WHERE a.status = 'completed' AND a.review_requested_at IS NULL AND a.end_at > ? AND t.status = 'active' LIMIT 100", [$ago('-3 days')]) as $a) {
    if (!q('UPDATE appointments SET review_requested_at = ? WHERE id = ? AND review_requested_at IS NULL', [$now, $a['id']])->rowCount()) continue;
    $title = "How was your visit to {$a['business']}?";
    send_mail($a['client_email'], $title, mail_template($title, '<p>Your feedback helps others choose.</p>', 'Leave a review', bookie_manage_url($a)), (int)$a['tenant_id']);
    $asked++;
}
$retried = 0;
if (mail_configured() || sms_configured()) {
    foreach (rows("SELECT id FROM email_outbox WHERE status IN ('failed','queued') AND attempts < 4 AND created_at > ? LIMIT 50", [$ago('-2 days')]) as $m) $retried += (int)deliver_outbox((int)$m['id']);
}
q("UPDATE subscriptions SET status = 'expired' WHERE current_period_end < ?", [$now]);
q('DELETE FROM rate_limits WHERE created_at < ?', [$ago('-1 day')]);
q('DELETE FROM auth_tokens WHERE expires_at < ?', [$ago('-7 days')]);
echo "$now holds=$holds expired=$expired completed=$done reminders=$reminders reviews=$asked resent=$retried\n";
