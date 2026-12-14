<?php
/* Bachs sends the client back here with ?checkout_id=; the payment is verified server to server before anything changes. */
require __DIR__ . '/../includes/public.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/bachs.php';
$id = get('checkout_id');
$p = preg_match('/^\w{4,80}$/', $id) ? row("SELECT reference, appointment_id FROM payments WHERE gateway_id = ? AND kind = 'booking'", [$id]) : null;
$paid = $p && bachs_settle($p['reference']);
$a = $p ? row('SELECT * FROM appointments WHERE id = ?', [$p['appointment_id']]) : null;
auth_start('Payment', $paid ? 'Payment received' : 'Payment not confirmed', $a ? 'Reference ' . $a['reference'] : '');
if ($paid && $a && $a['status'] === 'confirmed') echo '<p class="text-center text-sm">Your booking is confirmed. We have emailed the details.</p>';
elseif ($paid) echo '<p class="text-center text-sm">We received your payment, but the business needs to confirm your time. They have been notified.</p>';
else echo '<p class="text-center text-sm">We could not confirm a payment yet. If you were charged, the booking updates automatically once Bachs notifies us.</p>';
if ($a) echo '<a class="btn-primary mt-5 w-full" href="' . e(bookie_manage_url($a)) . '">View booking</a>';
auth_end();
