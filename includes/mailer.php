<?php
/* Every message is recorded in email_outbox first, then sent if the service is configured. */

/** SMTP details saved in Admin > Email, falling back to config.php. The password comes back decrypted. */
function smtp_settings(bool $refresh = false): array
{
    static $s = null;
    if ($s === null || $refresh) {
        $saved = val("SELECT value FROM platform_settings WHERE name = 'smtp'");
        if ($saved) {
            $s = json_decode($saved, true) + ['source' => 'admin'];
            $s['pass'] = decrypt_secret($s['pass']);
        } else $s = (app_config()['smtp'] ?? []) + ['source' => 'config'];
        $s += ['host' => '', 'port' => 587, 'user' => '', 'pass' => '', 'secure' => 'tls', 'from' => '', 'from_name' => 'Bookie'];
    }
    return $s;
}
function mail_configured(): bool { return smtp_settings()['host'] !== ''; }
function sms_configured(): bool { return (app_config()['sms']['api_key'] ?? '') !== ''; }

function mail_template(string $title, string $html, string $button = '', string $link = ''): string
{
    $btn = $button ? '<p style="margin:28px 0"><a href="' . e($link) . '" style="background:#0f766e;color:#fff;padding:12px 22px;border-radius:999px;text-decoration:none">' . e($button) . '</a></p><p style="font-size:12px;color:#888">' . e($link) . '</p>' : '';
    return '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:24px;color:#0f172a"><h2>' . e($title) . '</h2>' . $html . $btn . '</div>';
}

/** $later: with config 'mail_queue' on, leave it for cron/run.php so the visitor does not wait for the mail server. */
function send_mail(string $to, string $subject, string $body, ?int $tenantId = null, bool $later = false): bool
{
    $id = insert('email_outbox', ['tenant_id' => $tenantId, 'recipient' => $to, 'subject' => mb_substr($subject, 0, 200),
        'body' => $body, 'status' => mail_configured() ? 'queued' : 'logged', 'created_at' => now_utc()]);
    if ($later && !empty(app_config()['mail_queue'])) return true;
    return mail_configured() ? deliver_outbox($id) : false;
}

function send_sms(string $to, string $text, ?int $tenantId = null): bool
{
    $id = insert('email_outbox', ['tenant_id' => $tenantId, 'channel' => 'sms', 'recipient' => $to, 'subject' => 'SMS',
        'body' => $text, 'status' => sms_configured() ? 'queued' : 'logged', 'created_at' => now_utc()]);
    return sms_configured() ? deliver_outbox($id) : false;
}

function deliver_outbox(int $id): bool
{
    $m = row('SELECT * FROM email_outbox WHERE id = ?', [$id]);
    if (!$m) return false;
    try {
        if ($m['channel'] === 'sms') {
            $c = app_config()['sms'];
            $host = $c['username'] === 'sandbox' ? 'api.sandbox.africastalking.com' : 'api.africastalking.com';
            $ch = curl_init("https://$host/version1/messaging");
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => ['apiKey: ' . $c['api_key'], 'Accept: application/json'],
                CURLOPT_POSTFIELDS => http_build_query(array_filter(['username' => $c['username'], 'to' => $m['recipient'], 'message' => $m['body'], 'from' => $c['sender']]))]);
            curl_exec($ch);
            if (curl_getinfo($ch, CURLINFO_RESPONSE_CODE) >= 300 || curl_errno($ch)) throw new RuntimeException('SMS gateway rejected the message');
        } else {
            require_once __DIR__ . '/../vendor/PHPMailer/src/Exception.php';
            require_once __DIR__ . '/../vendor/PHPMailer/src/PHPMailer.php';
            require_once __DIR__ . '/../vendor/PHPMailer/src/SMTP.php';
            $c = smtp_settings();
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $c['host'];
            $mail->Port = (int)$c['port'];
            $mail->SMTPAuth = $c['user'] !== '';
            $mail->Username = $c['user'];
            $mail->Password = $c['pass'];
            $mail->SMTPSecure = $c['secure'];
            if ($c['secure'] === '') $mail->SMTPAutoTLS = false;
            $mail->Timeout = 10;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($c['from'], $c['from_name']);
            $mail->addAddress($m['recipient']);
            $mail->isHTML(true);
            $mail->Subject = $m['subject'];
            $mail->Body = $m['body'];
            $mail->send();
        }
        q("UPDATE email_outbox SET status='sent', attempts=attempts+1, error=NULL WHERE id=?", [$id]);
        return true;
    } catch (Throwable $ex) {
        q("UPDATE email_outbox SET status='failed', attempts=attempts+1, error=? WHERE id=?", [mb_substr($ex->getMessage(), 0, 400), $id]);
        return false;
    }
}

/** In-app bell notification. */
function notify_user(int $tenantId, int $userId, string $title, string $body = ''): void
{
    insert('notifications', ['tenant_id' => $tenantId, 'user_id' => $userId, 'title' => mb_substr($title, 0, 160), 'body' => mb_substr($body, 0, 400), 'created_at' => now_utc()]);
}
