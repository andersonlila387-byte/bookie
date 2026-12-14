<?php
/* Runs every file in database/migrations that has not run yet (command line only). */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../includes/bootstrap.php';
db()->exec('CREATE TABLE IF NOT EXISTS schema_migrations (name VARCHAR(120) PRIMARY KEY, ran_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$done = array_column(rows('SELECT name FROM schema_migrations'), 'name');
foreach (glob(__DIR__ . '/migrations/*.php') as $file) {
    $name = basename($file, '.php');
    if (in_array($name, $done, true)) continue;
    (require $file)();
    insert('schema_migrations', ['name' => $name, 'ran_at' => now_utc()]);
    echo "Ran $name\n";
}
