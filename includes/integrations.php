<?php
/* Google Calendar / Meet and Zoom. Every call fails softly: a booking never breaks because an outside service is down. */

function http_json(string $method, string $url, array $headers = [], $body = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_HTTPHEADER => $headers]);
    // XAMPP on Windows often ships without a CA bundle configured
    if (defined('CURLSSLOPT_NATIVE_CA')) curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $out = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    return ['code' => $code, 'ok' => $code >= 200 && $code < 300, 'data' => json_decode((string)$out, true) ?: []];
}

function oauth_providers(): array
{
    return [
        'google' => ['label' => 'Google Calendar & Meet', 'auth' => 'https://accounts.google.com/o/oauth2/v2/auth', 'token' => 'https://oauth2.googleapis.com/token',
            'extra' => ['scope' => 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/calendar.freebusy', 'access_type' => 'offline', 'prompt' => 'consent']],
        'zoom' => ['label' => 'Zoom', 'auth' => 'https://zoom.us/oauth/authorize', 'token' => 'https://zoom.us/oauth/token', 'extra' => []],
    ];
}
function oauth_configured(string $p): bool { return (app_config()[$p]['client_id'] ?? '') !== '' && (app_config()[$p]['client_secret'] ?? '') !== ''; }
function oauth_redirect_uri(): string { return url('integrations/callback.php'); }

function oauth_token_request(string $provider, array $params): ?array
{
    $c = app_config()[$provider];
    $headers = ['Content-Type: application/x-www-form-urlencoded'];
    if ($provider === 'zoom') $headers[] = 'Authorization: Basic ' . base64_encode($c['client_id'] . ':' . $c['client_secret']);
    else $params += ['client_id' => $c['client_id'], 'client_secret' => $c['client_secret']];
    $r = http_json('POST', oauth_providers()[$provider]['token'], $headers, http_build_query($params));
    return $r['ok'] && isset($r['data']['access_token']) ? $r['data'] : null;
}

function oauth_save(int $tenantId, int $userId, string $provider, array $tok): void
{
    q('INSERT INTO integration_accounts (tenant_id,user_id,provider,access_token,refresh_token,expires_at) VALUES (?,?,?,?,?,?)
       ON DUPLICATE KEY UPDATE access_token=VALUES(access_token), refresh_token=COALESCE(VALUES(refresh_token), refresh_token), expires_at=VALUES(expires_at)',
      [$tenantId, $userId, $provider, encrypt_secret($tok['access_token']),
       isset($tok['refresh_token']) ? encrypt_secret($tok['refresh_token']) : null,
       gmdate('Y-m-d H:i:s', time() + (int)($tok['expires_in'] ?? 3600) - 60)]);
}

/** A usable access token for this user, refreshing if needed; null when not connected. */
function oauth_access(int $userId, string $provider): ?string
{
    if (!oauth_configured($provider)) return null;
    $a = row('SELECT * FROM integration_accounts WHERE user_id = ? AND provider = ?', [$userId, $provider]);
    if (!$a) return null;
    if ($a['expires_at'] > now_utc()) return decrypt_secret($a['access_token']);
    $tok = oauth_token_request($provider, ['grant_type' => 'refresh_token', 'refresh_token' => decrypt_secret($a['refresh_token'])]);
    if (!$tok) return null;
    oauth_save((int)$a['tenant_id'], $userId, $provider, $tok);
    return $tok['access_token'];
}

function rfc3339(string $utc): string { return str_replace(' ', 'T', $utc) . 'Z'; }

/** Busy periods from the provider's Google calendar as [[startUtc, endUtc], ...]. */
function calendar_busy(int $userId, string $fromUtc, string $toUtc): array
{
    static $cache = [];
    $key = "$userId|$fromUtc|$toUtc";
    if (isset($cache[$key])) return $cache[$key];
    $token = oauth_access($userId, 'google');
    if (!$token) return $cache[$key] = [];
    $r = http_json('POST', 'https://www.googleapis.com/calendar/v3/freeBusy', ["Authorization: Bearer $token", 'Content-Type: application/json'],
        json_encode(['timeMin' => rfc3339($fromUtc), 'timeMax' => rfc3339($toUtc), 'items' => [['id' => 'primary']]]));
    $out = [];
    foreach ($r['data']['calendars']['primary']['busy'] ?? [] as $b) $out[] = [gmdate('Y-m-d H:i:s', strtotime($b['start'])), gmdate('Y-m-d H:i:s', strtotime($b['end']))];
    return $cache[$key] = $out;
}

/** Creates the calendar event / meeting link for a confirmed appointment, or moves it if it already exists. */
function calendar_sync(int $appointmentId): void
{
    $a = row('SELECT a.*, t.name AS business FROM appointments a JOIN tenants t ON t.id = a.tenant_id WHERE a.id = ?', [$appointmentId]);
    if (!$a || !$a['provider_id'] || $a['status'] !== 'confirmed') return;
    $pid = (int)$a['provider_id'];

    if ($a['location_type'] === 'zoom' && ($token = oauth_access($pid, 'zoom'))) {
        $payload = json_encode(['topic' => "{$a['service_names']} with {$a['client_name']}", 'type' => 2, 'start_time' => rfc3339($a['start_at']),
            'duration' => (int)((strtotime($a['end_at']) - strtotime($a['start_at'])) / 60)]);
        $headers = ["Authorization: Bearer $token", 'Content-Type: application/json'];
        if ($a['zoom_meeting_id']) {
            http_json('PATCH', 'https://api.zoom.us/v2/meetings/' . rawurlencode($a['zoom_meeting_id']), $headers, $payload);
        } else {
            $r = http_json('POST', 'https://api.zoom.us/v2/users/me/meetings', $headers, $payload);
            if ($r['ok']) q('UPDATE appointments SET zoom_meeting_id = ?, meeting_url = ? WHERE id = ?', [(string)$r['data']['id'], $r['data']['join_url'] ?? null, $a['id']]);
        }
    }

    if (!bookie_has_feature((int)$a['tenant_id'], 'calendar_sync') || !($token = oauth_access($pid, 'google'))) return;
    $event = ['summary' => "{$a['service_names']}: {$a['client_name']}", 'description' => "{$a['business']} booking {$a['reference']}",
        'start' => ['dateTime' => rfc3339($a['start_at'])], 'end' => ['dateTime' => rfc3339($a['end_at'])]];
    $headers = ["Authorization: Bearer $token", 'Content-Type: application/json'];
    $base = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';
    if ($a['google_event_id']) {
        http_json('PATCH', "$base/" . rawurlencode($a['google_event_id']), $headers, json_encode($event));
        return;
    }
    if ($a['location_type'] === 'google_meet') $event['conferenceData'] = ['createRequest' => ['requestId' => $a['reference'], 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]];
    $r = http_json('POST', "$base?conferenceDataVersion=1", $headers, json_encode($event));
    if ($r['ok']) q('UPDATE appointments SET google_event_id = ?, meeting_url = COALESCE(?, meeting_url) WHERE id = ?', [$r['data']['id'], $r['data']['hangoutLink'] ?? null, $a['id']]);
    else log_event('Google Calendar sync failed for booking ' . $a['reference'], 'warning', (int)$a['tenant_id'], $pid);
}

function calendar_remove(array $a): void
{
    if (!$a['provider_id']) return;
    if ($a['google_event_id'] && ($t = oauth_access((int)$a['provider_id'], 'google')))
        http_json('DELETE', 'https://www.googleapis.com/calendar/v3/calendars/primary/events/' . rawurlencode($a['google_event_id']), ["Authorization: Bearer $t"]);
    if ($a['zoom_meeting_id'] && ($t = oauth_access((int)$a['provider_id'], 'zoom')))
        http_json('DELETE', 'https://api.zoom.us/v2/meetings/' . rawurlencode($a['zoom_meeting_id']), ["Authorization: Bearer $t"]);
    q('UPDATE appointments SET google_event_id = NULL, zoom_meeting_id = NULL, meeting_url = NULL WHERE id = ?', [$a['id']]);
}
