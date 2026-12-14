<?php
function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['user_id'])) {
        $found = row('SELECT u.*, t.name AS tenant_name, t.slug AS tenant_slug, t.status AS tenant_status, t.timezone AS tenant_timezone,
                      t.currency, t.onboarded, a.password_hash, a.email_verified_at FROM users u JOIN tenants t ON t.id = u.tenant_id
                      JOIN accounts a ON a.id = u.account_id WHERE u.id = ?', [$_SESSION['user_id']]);
        // Re-checked on every request: deactivation, suspension and password changes end the session at once.
        if ($found && $found['is_active'] && $found['tenant_status'] === 'active' && (int)$found['session_version'] === ($_SESSION['sv'] ?? 0)) {
            $u = $found;
            $_SESSION['role'] = $found['role'];
            $_SESSION['tenant_id'] = (int)$found['tenant_id'];
        } else {
            unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['tenant_id'], $_SESSION['sv']);
        }
    }
    return $u;
}

function login_user(array $user): void
{
    $admin = $_SESSION['impersonator'] ?? null;
    session_regenerate_id(true);
    $_SESSION = ['user_id' => (int)$user['id'], 'tenant_id' => (int)$user['tenant_id'], 'role' => $user['role'],
                 'sv' => (int)$user['session_version'], 'last_seen' => time()];
    if ($admin) $_SESSION['impersonator'] = $admin;
    else q('UPDATE accounts SET last_user_id = ? WHERE id = ?', [$user['id'], $user['account_id']]);
}

function home_path(string $role): string { return $role === 'owner' ? 'owner/' : 'staff/'; }

/** Guard for tenant pages. Returns the signed-in user; checks CSRF on POST. */
function require_role(string ...$roles): array
{
    $u = current_user();
    if (!$u) { flash('Please sign in to continue.', 'error'); redirect('login.php'); }
    if (!in_array($u['role'], $roles, true)) redirect(home_path($u['role']));
    csrf_check();
    header('X-Frame-Options: DENY');
    return $u;
}

function current_admin(): ?array
{
    static $a = false;
    if ($a !== false) return $a;
    $a = null;
    if (!empty($_SESSION['super_admin_id'])) {
        $found = row('SELECT * FROM super_admins WHERE id = ?', [$_SESSION['super_admin_id']]);
        if ($found && (int)$found['session_version'] === ($_SESSION['asv'] ?? 0)) $a = $found;
    }
    return $a;
}

function require_admin(): array
{
    $a = current_admin();
    if (!$a) redirect('admin/login.php');
    csrf_check();
    header('X-Frame-Options: DENY');
    return $a;
}

function password_problem(string $pw, string $confirm): ?string
{
    if (strlen($pw) < 8) return 'Password must be at least 8 characters.';
    if (strlen($pw) > 72) return 'Password must be at most 72 characters.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return 'Use both letters and numbers in the password.';
    if ($pw !== $confirm) return 'The passwords do not match.';
    return null;
}

/** Single-use link token; only its hash is stored. */
function make_token(int $userId, string $type, int $hours): string
{
    q('DELETE FROM auth_tokens WHERE user_id = ? AND type = ?', [$userId, $type]);
    $token = bin2hex(random_bytes(32));
    insert('auth_tokens', ['user_id' => $userId, 'type' => $type, 'token_hash' => hash('sha256', $token),
        'expires_at' => gmdate('Y-m-d H:i:s', time() + $hours * 3600)]);
    return $token;
}
function find_token(string $token, string $type): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    return row('SELECT t.id AS token_id, u.*, a.password_hash, a.email_verified_at FROM auth_tokens t JOIN users u ON u.id = t.user_id LEFT JOIN accounts a ON a.id = u.account_id
                WHERE t.token_hash = ? AND t.type = ? AND t.used_at IS NULL AND t.expires_at > ?', [hash('sha256', $token), $type, now_utc()]);
}
function use_token(int $tokenId): void { q('UPDATE auth_tokens SET used_at = ? WHERE id = ?', [now_utc(), $tokenId]); }

/** Sends an auth link. On a local install without SMTP the link is also shown on screen. */
function send_link(string $email, string $subject, string $intro, string $button, string $link, ?int $tenantId): bool
{
    $sent = send_mail($email, $subject, mail_template($subject, "<p>$intro</p>", $button, $link), $tenantId);
    if (!mail_configured() && is_local_visit()) $_SESSION['dev_link'] = $link;
    // false only when a mail server is set up and refused the message
    return $sent || !mail_configured();
}

/** Admin > Email can switch this off; it is on unless saved as off. */
function email_verification_on(): bool { return val("SELECT value FROM platform_settings WHERE name = 'verify_email'") !== '0'; }

function send_verify_link(int $userId, string $email, int $tenantId): bool
{
    return send_link($email, 'Verify your Bookie email', 'Confirm your email address to start using your workspace.', 'Verify email',
        url('verify.php?token=' . make_token($userId, 'verify', 48)), $tenantId);
}

/** Says nothing about whether the account exists. */
function send_reset_link(string $email): void
{
    if (!valid_email($email) || !rate_limit('forgot:' . client_ip(), 6, 3600) || !rate_limit('forgot:' . $email, 3, 3600)) return;
    $u = row('SELECT id, tenant_id FROM users WHERE email = ? AND is_active = 1 AND account_id IS NOT NULL', [$email]);
    if ($u) send_link($email, 'Reset your Bookie password', 'Use this link within one hour to set a new password. Ignore this message if you did not ask for it.', 'Reset password',
        url('reset.php?token=' . make_token((int)$u['id'], 'reset', 1)), (int)$u['tenant_id']);
}
