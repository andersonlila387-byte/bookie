<?php
/* Every address that is not a real file lands here. Only the private admin address opens anything. */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/public_urls.php';

// on a business address every unknown path belongs to that business's website
if (tenant_host_slug() !== null) { require __DIR__ . '/booking/store.php'; exit; }

$base = rtrim((string)parse_url(app_config()['base_url'], PHP_URL_PATH), '/') . '/';
$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$parts = str_starts_with($path, $base) ? explode('/', substr($path, strlen($base))) : [];

if (($parts[0] ?? '') === admin_path() && count($parts) <= 2) {
    if (count($parts) === 1) { header('Location: ' . url('admin/')); exit; }
    $name = $parts[1] === '' ? 'index' : $parts[1];
    $typed = str_ends_with($name, '.php');
    if ($typed) $name = substr($name, 0, -4);
    $page = "$name.php";
    if (preg_match('/^[a-z_]+$/', $name) && is_file(__DIR__ . "/includes/console/$page")) {
        if ($typed && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
            $query = (string)($_SERVER['QUERY_STRING'] ?? '');
            header('Location: ' . url("admin/$page" . ($query !== '' ? "?$query" : '')));
            exit;
        }
        $_SERVER['SCRIPT_NAME'] = $base . "console/$page";   // the sidebar highlights by file name
        header('X-Robots-Tag: noindex, nofollow');
        require __DIR__ . "/includes/console/$page";
        exit;
    }
}

// the same answer for every other unknown address, so nothing can be told apart
http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><title>Page not found</title><p style="font:16px sans-serif;text-align:center;margin-top:20vh">Page not found.</p>';
