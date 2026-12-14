<?php
/* People and their memberships. An account is one sign-in; a `users` row is that person in one business. */

function account_by_email(string $email): ?array { return row('SELECT * FROM accounts WHERE email = ?', [strtolower($email)]); }

/** Joins a membership to the person with this email, creating the account on their first one. */
function link_account(int $userId, string $email, string $passwordHash, bool $verified = false, bool $terms = false): int
{
    $email = strtolower($email);
    $account = account_by_email($email);
    $id = $account ? (int)$account['id'] : insert('accounts', ['email' => $email, 'password_hash' => $passwordHash,
        'email_verified_at' => $verified ? now_utc() : null, 'terms_accepted_at' => $terms ? now_utc() : null, 'created_at' => now_utc()]);
    q('UPDATE users SET account_id = ? WHERE id = ?', [$id, $userId]);
    return $id;
}

/** The password belongs to the person, so changing it signs them out of every business. */
function set_account_password(int $accountId, string $password): void
{
    q('UPDATE accounts SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $accountId]);
    q('UPDATE users SET session_version = session_version + 1 WHERE account_id = ?', [$accountId]);
}

/** Every business this person belongs to, the one used last first. */
function memberships(int $accountId): array
{
    return rows('SELECT u.*, t.name AS tenant_name, t.status AS tenant_status, t.onboarded FROM users u
                 JOIN tenants t ON t.id = u.tenant_id AND t.deleted_at IS NULL JOIN accounts a ON a.id = u.account_id
                 WHERE u.account_id = ? ORDER BY u.id = a.last_user_id DESC, u.id', [$accountId]);
}
function can_use(array $membership): bool { return $membership['is_active'] && $membership['tenant_status'] === 'active'; }

/** An account with no business left is removed, so the email can sign up again. */
function drop_orphan_accounts(): void { q('DELETE FROM accounts WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.account_id = accounts.id)'); }

/** Removes a business's people and website. Bookings, payments and payouts stay as records. */
function remove_business(int $tenantId): void
{
    foreach (['users', 'storefronts', 'clients', 'reviews', 'slot_holds'] as $table) q("DELETE FROM $table WHERE tenant_id = ?", [$tenantId]);
    q("UPDATE tenants SET deleted_at = ?, status = 'suspended', bachs_secret = NULL, bachs_webhook = NULL, logo_url = NULL WHERE id = ?", [now_utc(), $tenantId]);
    drop_orphan_accounts();
}
