<?php
/* Common start of every super admin page. No tenant filters here: the whole platform is visible. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
$admin = require_admin();

function admin_log(string $message): void { log_event('Admin: ' . $message, 'security', 0, 0); }
function admin_start(string $title): void { app_start('admin', $title); }

require_once __DIR__ . '/subscription.php';

/** A payment amount in naira, so different currencies can be added up. */
function admin_naira(float $amount, string $currency): float
{
    return convert_money($amount, $currency, PLATFORM_CURRENCY);
}

/**
 * Every business with its plan. state: active (paying), trial, expired or suspended.
 * lapsed = a paid plan that ran out in the last 30 days.
 */
function admin_subscriptions(): array
{
    $list = rows('SELECT t.id, t.name, t.slug, t.status AS tenant_status, t.created_at, (SELECT email FROM users WHERE tenant_id = t.id AND role = \'owner\' ORDER BY id LIMIT 1) AS owner_email, s.status AS sub_status, s.current_period_end, p.id AS plan_id, p.name AS plan_name, p.price_ngn
                  FROM tenants t LEFT JOIN subscriptions s ON s.tenant_id = t.id LEFT JOIN subscription_plans p ON p.id = s.plan_id WHERE t.deleted_at IS NULL ORDER BY t.created_at DESC');
    $now = now_utc();
    $monthAgo = gmdate('Y-m-d H:i:s', time() - 30 * 86400);
    foreach ($list as &$r) {
        $live = $r['sub_status'] && $r['sub_status'] !== 'expired' && $r['current_period_end'] > $now;
        $r['state'] = $r['tenant_status'] !== 'active' ? 'suspended' : (!$live ? 'expired' : ($r['sub_status'] === 'trial' ? 'trial' : 'active'));
        $r['lapsed'] = !$live && $r['sub_status'] && $r['sub_status'] !== 'trial' && $r['current_period_end'] > $monthAgo && $r['current_period_end'] <= $now;
    }
    return $list;
}

/* ---------- tables: three-dot row menus and pop-up forms ---------- */

/** Items are [label, href] links, or raw HTML such as a small form. Prefix a label with ! to show it in red. */
function row_menu(string $id, string $for, array $items): string
{
    $out = '<div class="flex justify-end"><button type="button" class="menu-dots" popovertarget="' . e($id) . '" aria-label="' . e("Actions for $for") . '">'
         . '<svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>'
         . '<div id="' . e($id) . '" popover class="row-menu">';
    foreach ($items as $item) {
        if (is_string($item)) { $out .= $item; continue; }
        [$label, $href] = $item;
        $out .= '<a class="menu-item' . ($label[0] === '!' ? ' is-danger' : '') . '" href="' . e($href) . '">' . e(ltrim($label, '!')) . '</a>';
    }
    return $out . '</div></div>';
}

/** A pop-up that opens as soon as the page loads. Follow with the body, then dialog_end(). */
function dialog_start(string $title, string $sub = ''): void
{
    echo '<dialog data-open class="m-auto max-h-[92vh] w-[min(28rem,92vw)] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/40"><div class="p-6">'
       . '<div class="mb-4 flex items-start justify-between gap-3"><div class="min-w-0"><h3 class="font-bold text-slate-900">' . e($title) . '</h3><p class="truncate text-sm text-slate-500">' . e($sub) . '</p></div>'
       . '<button type="button" class="text-2xl leading-none text-slate-400" data-close aria-label="Close">×</button></div>';
}
function dialog_end(): void { echo '</div></dialog>'; }

/** One summary card at the top of an admin page. */
function admin_stat(string $label, $value, string $note, string $icon): string
{
    return '<div class="card p-4"><div class="flex items-start justify-between gap-2"><p class="text-sm font-medium text-slate-600">' . e($label) . '</p>'
         . '<span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-accent/10 text-accent">' . icon($icon, 'h-4 w-4') . '</span></div>'
         . '<p class="stat-value !mt-1">' . e($value) . '</p><p class="mt-0.5 text-xs text-slate-500">' . e($note) . '</p></div>';
}

/* ---------- suspending and deleting ---------- */

const ADMIN_REASONS = [
    'Payment for your subscription is overdue.',
    'We received complaints from clients about this account.',
    'The account was used in a way that breaks our terms of use.',
    'We noticed unusual activity and need to protect the account.',
    'You asked us to close this account.',
];

/** The reason box used by the suspend and delete pop-ups. It is emailed, so it is required. */
function reason_fields(): string
{
    $out = '<label class="mb-3 block"><span class="label">Common reasons</span><select class="input" data-fill="#reason" autofocus><option value="">Choose one, or write your own</option>';
    foreach (ADMIN_REASONS as $r) $out .= '<option>' . e($r) . '</option>';
    return $out . '</select></label><label class="mb-3 block"><span class="label">Reason sent in the email</span>'
         . '<textarea class="input" id="reason" name="reason" rows="3" maxlength="500" required></textarea></label>';
}

/** A business is told at its contact address and at each owner's sign-in address. */
function tenant_emails(array $tenant): array
{
    $list = [(string)$tenant['email'], ...array_column(rows("SELECT email FROM users WHERE tenant_id = ? AND role = 'owner'", [$tenant['id']]), 'email')];
    return array_values(array_unique(array_filter(array_map(fn($e) => strtolower(trim($e)), $list), 'valid_email')));
}

/** Emails the notice and returns a sentence saying truthfully what happened to it. */
function admin_notify(array $to, string $subject, string $message, string $reason, ?int $tenantId): string
{
    if (!$to) return 'No email address on file, so nobody was emailed.';
    $html = '<p>' . e($message) . '</p>' . ($reason !== '' ? '<p><b>Reason:</b><br>' . nl2br(e($reason)) . '</p>' : '') . '<p>If you think this is a mistake, reply to this email.</p>';
    $ok = true;
    foreach ($to as $email) $ok = send_mail($email, $subject, mail_template($subject, $html), $tenantId) && $ok;
    if (!mail_configured()) return 'The email was NOT sent: set up Email (SMTP) first. A copy is in System Logs.';
    return $ok ? 'Email sent to ' . implode(' and ', $to) . '.' : 'The email could not be delivered. See System Logs.';
}
