<?php
/* Run daily: copies the database and uploads to a folder outside the website and keeps the last 14 days. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../includes/bootstrap.php';
$cfg = app_config();
$root = dirname(__DIR__);
$dir = rtrim($cfg['backup_dir'] ?? dirname($root, 2) . '/backups/bookie-daily', '/\\') . '/' . gmdate('Y-m-d');
if (!is_dir($dir) && !mkdir($dir, 0700, true)) exit("Cannot create $dir\n");

$dump = $cfg['mysqldump'] ?? (is_file('C:/xampp/mysql/bin/mysqldump.exe') ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump');
$db = $cfg['db'];
$env = getenv() + ['MYSQL_PWD' => $db['pass']];   // keeps the password off the command line
$p = proc_open([$dump, '-h', $db['host'], '-u', $db['user'], '--single-transaction', '--result-file=' . "$dir/database.sql", $db['name']],
    [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
$err = stream_get_contents($pipes[2]);
if (proc_close($p) !== 0 || !filesize("$dir/database.sql")) { log_event('Backup failed: ' . $err, 'error', 0, 0); exit("Database backup failed: $err\n"); }

// uploads, and the settings file (its key is needed to read saved secrets)
@unlink("$dir/files.tar");
$tar = new PharData("$dir/files.tar");
$tar->addFile("$root/config.php", 'config.php');
foreach (glob("$root/uploads/*") as $f) if (is_file($f)) $tar->addFile($f, 'uploads/' . basename($f));

foreach (glob(dirname($dir) . '/????-??-??') as $old) {
    if (basename($old) >= gmdate('Y-m-d', strtotime('-14 days'))) continue;
    array_map('unlink', glob("$old/*"));
    rmdir($old);
}
echo "Backed up to $dir\n";
