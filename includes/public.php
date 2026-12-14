<?php
/* Helpers for the public (anonymous) booking pages and API. */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/scheduling.php';

function public_tenant(string $slug): ?array
{
    if (!preg_match('/^[a-z0-9-]{1,80}$/', $slug)) return null;
    return row("SELECT * FROM tenants WHERE slug = ? AND status = 'active' AND onboarded = 1", [$slug]);
}

/** Published services (those inside a storefront category), optionally for one storefront. */
function public_services(int $tenantId, ?int $storefrontId = null): array
{
    return rows('SELECT s.*, c.name AS category, c.storefront_id FROM services s JOIN service_categories c ON c.id = s.category_id
                 WHERE s.tenant_id = ? AND s.is_active = 1' . ($storefrontId ? ' AND c.storefront_id = ' . $storefrontId : '') . ' ORDER BY c.sort_order, c.name, s.name', [$tenantId]);
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

function json_input(): array
{
    // requiring a JSON content type stops plain cross-site form posts
    if (!is_post() || !str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) json_out(['error' => 'Bad request'], 400);
    $data = json_decode(file_get_contents('php://input', false, null, 0, 20000), true);
    if (!is_array($data)) json_out(['error' => 'Bad request'], 400);
    return $data;
}

/** Common wrapper: tenant lookup, rate limit and friendly errors. */
function api_run(string $slug, string $bucket, int $max, callable $fn): never
{
    try {
        if (!rate_limit("$bucket:" . client_ip(), $max, 600)) json_out(['error' => 'Too many requests. Please wait a few minutes.'], 429);
        $tenant = public_tenant($slug);
        if (!$tenant) json_out(['error' => 'This booking page is not available.'], 404);
        json_out($fn($tenant));
    } catch (BookingError $ex) {
        json_out(['error' => $ex->getMessage()], 409);
    } catch (Throwable $ex) {
        log_event('API error: ' . $ex->getMessage(), 'error', 0, 0);
        json_out(['error' => 'Something went wrong. Please try again.'], 500);
    }
}

function str_in(array $in, string $key): string { return isset($in[$key]) && is_scalar($in[$key]) ? trim((string)$in[$key]) : ''; }
