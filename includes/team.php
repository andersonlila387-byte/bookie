<?php
/* Team invitations and the weekly hours editor, shared by the wizard, owner and staff pages. */

/** Creates a pending member and emails the set-password link. Returns an error message or null. */
function invite_member(int $tenantId, string $name, string $email, string $role, string $position = ''): ?string
{
    $email = strtolower(trim($email));
    if (mb_strlen(trim($name)) < 2 || !valid_email($email)) return 'Enter a name and a valid email address.';
    if (val('SELECT 1 FROM users WHERE tenant_id = ? AND email = ?', [$tenantId, $email])) return 'That person is already on your team.';
    if (!bookie_staff_limit_check($tenantId)['allowed']) return 'Your plan has no free staff seats. Upgrade under Billing.';
    $uid = insert('users', ['tenant_id' => $tenantId, 'name' => mb_substr(trim($name), 0, 120), 'email' => $email,
        'role' => $role === 'owner' ? 'owner' : 'staff', 'position' => mb_substr($position, 0, 80), 'created_at' => now_utc()]);
    send_invite($tenantId, $uid, $email);
    log_event("Invited $email", 'info', $tenantId);
    return null;
}

function send_invite(int $tenantId, int $userId, string $email): void
{
    $business = (string)val('SELECT name FROM tenants WHERE id = ?', [$tenantId]);
    $how = account_by_email($email) ? 'Join with the Bookie password you already have.' : 'Set your password to sign in.';
    send_link($email, "Join $business on Bookie", e($business) . " has invited you to their team. $how The link lasts 7 days.",
        'Accept invitation', url('invite.php?token=' . make_token($userId, 'invite', 168)), $tenantId);
}

function week_days(): array { return [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']; }

function hours_of(int $userId): array
{
    $out = [];
    foreach (rows('SELECT * FROM availability WHERE user_id = ?', [$userId]) as $r) $out[(int)$r['day_of_week']] = [substr($r['start_time'], 0, 5), substr($r['end_time'], 0, 5)];
    return $out;
}

function hours_fields(array $hours): string
{
    $out = '<div class="divide-y divide-slate-100">';
    foreach (week_days() as $d => $label) {
        [$from, $to] = $hours[$d] ?? ['09:00', '17:00'];
        $out .= '<div class="flex flex-wrap items-center gap-2 px-4 py-3"><label class="mr-auto flex items-center gap-2 text-sm font-medium"><input type="checkbox" class="check" name="day[' . $d . ']" value="1"' . (isset($hours[$d]) ? ' checked' : '') . '> ' . $label . '</label>'
            . '<input type="time" class="input !w-[7.25rem] !px-2" name="from[' . $d . ']" value="' . $from . '" aria-label="' . $label . ' start"><span class="text-xs text-slate-400">to</span>'
            . '<input type="time" class="input !w-[7.25rem] !px-2" name="to[' . $d . ']" value="' . $to . '" aria-label="' . $label . ' end"></div>';
    }
    return $out . '</div>';
}

function hours_from_post(): array
{
    $hours = [];
    foreach (array_keys(post_list('day')) as $d) {
        $from = post_list('from')[$d] ?? '';
        $to = post_list('to')[$d] ?? '';
        if (is_string($from) && is_string($to)) $hours[(int)$d] = [substr($from, 0, 5), substr($to, 0, 5)];
    }
    return $hours;
}
