<?php
/**
 * Installer (command line only).
 *   php database/setup.php          create database, tables, config.php and plans
 *   php database/setup.php --demo   also add the sample "jaytech" barber shop
 *   add --fresh to drop an existing bookie database first
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

const DEMO_OWNER_EMAIL = 'owner@example.com';
const DEMO_STAFF_EMAIL = 'staff@example.com';
const DEMO_PASSWORD    = 'Demo#Bookie2026';   // sample accounts only

$root = dirname(__DIR__);
if (!is_file("$root/config.php")) {
    $cfg = file_get_contents("$root/config.example.php");
    $cfg = str_replace("'app_key'  => ''", "'app_key'  => '" . bin2hex(random_bytes(32)) . "'", $cfg);
    $cfg = str_replace("'admin_path' => ''", "'admin_path' => 'control-" . bin2hex(random_bytes(5)) . "'", $cfg);
    file_put_contents("$root/config.php", $cfg);
    echo "Created config.php\n";
}
require "$root/db.php";
$c = app_config()['db'];
$server = new PDO("mysql:host={$c['host']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$name = preg_replace('/\W/', '', $c['name']);
if (in_array('--fresh', $argv, true)) $server->exec("DROP DATABASE IF EXISTS `$name`");
$server->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

require "$root/includes/bootstrap.php";
if (!val("SHOW TABLES LIKE 'tenants'")) {
    foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r", '', file_get_contents(__DIR__ . '/schema.sql'))))) as $sql) db()->exec($sql);
    echo "Created tables\n";
}
// upgrade a database made before payments moved to Bachs
if (!val("SHOW COLUMNS FROM tenants LIKE 'bachs_secret'")) {
    db()->exec('ALTER TABLE tenants ADD bachs_secret TEXT NULL AFTER logo_url, ADD bachs_webhook TEXT NULL AFTER bachs_secret, DROP COLUMN paystack_public, DROP COLUMN paystack_secret');
    db()->exec('ALTER TABLE payments ADD gateway_id VARCHAR(80) NULL AFTER reference, ADD KEY (gateway_id)');
    echo "Updated tables for Bachs\n";
}
if (!val("SHOW TABLES LIKE 'platform_settings'")) {
    db()->exec('CREATE TABLE platform_settings (name VARCHAR(40) PRIMARY KEY, value TEXT NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    echo "Added platform settings\n";
}
// withdrawals of money held for businesses
if (!val("SHOW TABLES LIKE 'payouts'")) {
    db()->exec("CREATE TABLE payouts (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          tenant_id INT UNSIGNED NOT NULL,
          requested_by INT UNSIGNED NOT NULL,
          amount DECIMAL(12,2) NOT NULL,
          currency CHAR(3) NOT NULL,
          status ENUM('requested','paid','rejected','canceled') NOT NULL DEFAULT 'requested',
          bank_name VARCHAR(80) NOT NULL,
          account_name VARCHAR(120) NOT NULL,
          account_number TEXT NOT NULL,
          note VARCHAR(500) NULL COMMENT 'transfer reference, or why it was rejected',
          created_at DATETIME NOT NULL,
          decided_at DATETIME NULL,
          KEY (tenant_id, status),
          FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "Added payouts\n";
}
// businesses can collect through Bookie's own Bachs account
foreach (['tenants' => ['bookie_checkout', 'bachs_webhook'], 'payments' => ['to_platform', 'gateway_id']] as $table => [$column, $after]) {
    if (!val("SHOW COLUMNS FROM $table LIKE '$column'")) {
        db()->exec("ALTER TABLE $table ADD $column TINYINT(1) NOT NULL DEFAULT 0 AFTER $after");
        echo "Added $column to $table\n";
    }
}
// reasons the platform admin gives when suspending
foreach (['tenants' => 'status', 'users' => 'is_active'] as $table => $after) {
    if (!val("SHOW COLUMNS FROM $table LIKE 'suspend_reason'")) {
        db()->exec("ALTER TABLE $table ADD suspend_reason VARCHAR(500) NULL AFTER $after");
        echo "Added suspension reasons to $table\n";
    }
}
// plan prices are now set in naira: carry dollar prices over at the same value
if (val("SHOW COLUMNS FROM subscription_plans LIKE 'price_usd'")) {
    db()->exec('ALTER TABLE subscription_plans CHANGE price_usd price_ngn DECIMAL(12,2) NOT NULL');
    q('UPDATE subscription_plans SET price_ngn = ROUND(price_ngn * ?)', [bookie_currencies()['NGN'][1]]);
    echo "Plan prices are now in naira\n";
}
if (!val('SELECT COUNT(*) FROM subscription_plans')) {
    foreach ([
        ['Bookie Pro', 23250, 10, 'bookings_unlimited,calendar_sync', 0, 1],
        ['Growth', 60450, 25, 'bookings_unlimited,calendar_sync,custom_domain_ready', 1, 2],
        ['Business', 137950, null, 'bookings_unlimited,calendar_sync,custom_domain_ready,priority_support', 0, 3],
    ] as [$n, $price, $limit, $features, $popular, $sort]) {
        insert('subscription_plans', ['name' => $n, 'price_ngn' => $price, 'staff_limit' => $limit, 'features' => $features, 'is_popular' => $popular, 'sort_order' => $sort]);
    }
    echo "Added plans\n";
}

require __DIR__ . '/migrate.php';

if (in_array('--demo', $argv, true) && !val('SELECT 1 FROM users WHERE email = ?', [DEMO_OWNER_EMAIL])) {
    require "$root/includes/catalog.php";
    require "$root/includes/scheduling.php";
    $tid = create_tenant('jaytech', 'NG');
    $hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);
    $owner = insert('users', ['tenant_id' => $tid, 'name' => 'Olagundoye Joseph', 'email' => DEMO_OWNER_EMAIL,
        'role' => 'owner', 'created_at' => now_utc()]);
    $staff = insert('users', ['tenant_id' => $tid, 'name' => 'Sunset Beach', 'email' => DEMO_STAFF_EMAIL,
        'role' => 'staff', 'position' => 'Barber', 'created_at' => now_utc()]);
    link_account($owner, DEMO_OWNER_EMAIL, $hash, true, true);
    link_account($staff, DEMO_STAFF_EMAIL, $hash, true, true);
    $menu = [];
    foreach (bookie_industries()['barber']['menu'] as $category => $services) foreach ($services as $s) $menu[$category][] = $s;
    $sf = create_storefront($tid, 'Barber', 'barber', 'ember');
    import_menu($tid, $sf, $menu, 'NGN', [$owner, $staff]);
    require_once __DIR__ . '/../includes/sites.php';
    $site = row('SELECT * FROM storefronts WHERE id = ?', [$sf]);
    ensure_pages($site);
    publish_site(row('SELECT * FROM storefronts WHERE id = ?', [$sf]));   // the sample shop is public
    foreach ([$owner, $staff] as $uid) save_hours($tid, $uid, array_fill_keys([1, 2, 3, 4, 5, 6], ['09:00', '17:00']));
    q('UPDATE tenants SET onboarded = 1, phone = ?, email = ?, address = ? WHERE id = ?', ['+234 800 000 0000', DEMO_OWNER_EMAIL, 'Okitipupa, Ondo State', $tid]);
    // a few bookings so the dashboard and lists are not empty
    $zone = new DateTimeZone('Africa/Lagos');
    $sids = array_column(rows('SELECT id FROM services WHERE tenant_id = ? ORDER BY id', [$tid]), 'id');
    foreach ([['today 14:00', 'Adetoro Saturday', $owner], ['tomorrow 10:00', 'Chidi Okafor', $staff], ['+2 days 11:30', 'Funke Adeyemi', $owner], ['+3 days 15:00', 'Tunde Bello', $staff]] as $i => [$when, $client, $who]) {
        create_booking($tid, ['service_ids' => [$sids[$i]], 'provider_id' => $who, 'start' => local_to_utc((new DateTime($when, $zone))->format('Y-m-d H:i:s'), $zone),
            'name' => $client, 'email' => "client$i@example.com", 'by_team' => true]);
    }
    echo "Added demo business. Sign-in details are the DEMO_ constants at the top of database/setup.php\n";
}
echo "Done. Open " . url() . "\n";
