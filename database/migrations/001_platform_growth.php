<?php
/* Kept money records, ledger, admin two-step, websites, clients, reviews, discount codes. */
return function () {
    $column = fn (string $t, string $c) => (bool)row("SHOW COLUMNS FROM $t LIKE " . db()->quote($c));
    $add = function (string $t, string $c, string $def) use ($column) { if (!$column($t, $c)) db()->exec("ALTER TABLE $t ADD $c $def"); };
    $table = fn (string $sql) => db()->exec("CREATE TABLE IF NOT EXISTS $sql ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $add('tenants', 'deleted_at', 'DATETIME NULL');
    $add('users', 'terms_accepted_at', 'DATETIME NULL');
    $add('super_admins', 'totp_secret', 'TEXT NULL');
    $add('storefronts', 'settings', 'TEXT NULL');
    db()->exec("ALTER TABLE storefronts MODIFY theme VARCHAR(30) NOT NULL DEFAULT 'studio'");
    $add('appointments', 'discount', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
    $add('appointments', 'coupon_code', 'VARCHAR(30) NULL');
    $add('appointments', 'review_requested_at', 'DATETIME NULL');

    // money records must never disappear with a business
    foreach (['payments', 'payouts'] as $t) {
        $fk = row("SELECT CONSTRAINT_NAME AS n, DELETE_RULE AS r FROM information_schema.REFERENTIAL_CONSTRAINTS
                   WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME = 'tenants'", [$t]);
        if ($fk && $fk['r'] !== 'RESTRICT') {
            db()->exec("ALTER TABLE $t DROP FOREIGN KEY {$fk['n']}");
            db()->exec("ALTER TABLE $t ADD CONSTRAINT {$t}_tenant_keep FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT");
        }
    }
    $table("ledger_entries (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL,
        amount DECIMAL(12,2) NOT NULL, type ENUM('payment','refund','payout') NOT NULL, payment_id INT UNSIGNED NULL, payout_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL, UNIQUE KEY (type, payment_id), UNIQUE KEY (type, payout_id), KEY (tenant_id, currency),
        FOREIGN KEY (tenant_id) REFERENCES tenants(id))");
    q("INSERT IGNORE INTO ledger_entries (tenant_id, currency, amount, type, payment_id, created_at)
       SELECT tenant_id, currency, amount, 'payment', id, COALESCE(paid_at, created_at) FROM payments WHERE to_platform = 1 AND status = 'success'");
    q("INSERT IGNORE INTO ledger_entries (tenant_id, currency, amount, type, payout_id, created_at)
       SELECT tenant_id, currency, -amount, 'payout', id, COALESCE(decided_at, created_at) FROM payouts WHERE status = 'paid'");

    $table("site_pages (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, storefront_id INT UNSIGNED NOT NULL,
        slug VARCHAR(60) NOT NULL, title VARCHAR(80) NOT NULL, is_home TINYINT(1) NOT NULL DEFAULT 0, in_nav TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0, draft MEDIUMTEXT NOT NULL, published MEDIUMTEXT NULL, updated_at DATETIME NOT NULL,
        UNIQUE KEY (storefront_id, slug), KEY (tenant_id),
        FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE, FOREIGN KEY (storefront_id) REFERENCES storefronts(id) ON DELETE CASCADE)");
    $table("tenant_slug_history (slug VARCHAR(80) PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
        FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE)");
    $table("clients (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, email VARCHAR(190) NOT NULL, name VARCHAR(160) NOT NULL,
        phone VARCHAR(40) NULL, notes TEXT NULL, created_at DATETIME NOT NULL, UNIQUE KEY (tenant_id, email),
        FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE)");
    q("INSERT IGNORE INTO clients (tenant_id, email, name, phone, created_at)
       SELECT tenant_id, client_email, client_name, client_phone, created_at FROM appointments ORDER BY created_at DESC");
    $table("reviews (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, appointment_id INT UNSIGNED NOT NULL UNIQUE,
        rating TINYINT NOT NULL, comment VARCHAR(600) NULL, name VARCHAR(80) NOT NULL, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
        FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE)");
    $table("coupons (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, code VARCHAR(30) NOT NULL,
        type ENUM('percent','fixed') NOT NULL, value DECIMAL(12,2) NOT NULL, max_uses INT NULL, used INT NOT NULL DEFAULT 0, expires_on DATE NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1, UNIQUE KEY (tenant_id, code), FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE)");
};
