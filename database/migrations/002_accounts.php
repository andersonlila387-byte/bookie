<?php
/*
 * One person, several businesses. `accounts` is the person (email and password);
 * each `users` row is now that person's membership in one business.
 */
return function (): void {
    $db = db();
    $db->exec('CREATE TABLE IF NOT EXISTS accounts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        email_verified_at DATETIME NULL,
        terms_accepted_at DATETIME NULL,
        last_user_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->exec('ALTER TABLE users ADD account_id INT UNSIGNED NULL AFTER tenant_id');
    $db->exec('INSERT INTO accounts (email, password_hash, email_verified_at, terms_accepted_at, created_at)
               SELECT email, password_hash, email_verified_at, terms_accepted_at, created_at FROM users WHERE password_hash IS NOT NULL');
    $db->exec('UPDATE users u JOIN accounts a ON a.email = u.email SET u.account_id = a.id WHERE u.password_hash IS NOT NULL');
    // the same email may now be on several businesses, once each
    $db->exec('ALTER TABLE users ADD UNIQUE KEY users_business_email (tenant_id, email), ADD KEY users_email (email), DROP INDEX email,
               ADD CONSTRAINT users_account FOREIGN KEY (account_id) REFERENCES accounts(id)');
    $db->exec('ALTER TABLE users DROP COLUMN password_hash, DROP COLUMN email_verified_at, DROP COLUMN terms_accepted_at');
};
