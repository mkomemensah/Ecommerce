<?php
// sends emails through smtp (settings are in .env)
// uses phpmailer if it's installed, otherwise our own small smtp client
// never says an email was sent when it wasn't
class MailerClass
{
    // is the email set up in .env
    public static function configured(): bool
    {
        return env('MAIL_HOST') && env('MAIL_PORT') && env('MAIL_FROM_ADDRESS');
    }

    // sends one email, attachments are [['name','mime','data'], ...]
    public static function send(string $to, string $subject, string $html, array $attachments = []): array
    {
        if (!self::configured()) {
            return ['ok' => false, 'status' => 'not_configured', 'error' => 'SMTP is not configured in .env'];
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 'failed', 'error' => 'Invalid recipient address'];
        }
        try {
            $autoload = BASE_PATH . '/vendor/autoload.php';
            if (is_file($autoload)) { require_once $autoload; }
            if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                self::sendPhpMailer($to, $subject, $html, $attachments);
            } else {
                self::sendNative($to, $subject, $html, $attachments);
            }
            return ['ok' => true, 'status' => 'sent', 'error' => null];
        } catch (Throwable $e) {
            log_error('[MAIL] ' . $e->getMessage());
            return ['ok' => false, 'status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 300)];
        }
    }

    private static function sendPhpMailer(string $to, string $subject, string $html, array $attachments): void
    {
        $m = new PHPMailer\PHPMailer\PHPMailer(true);
        $m->isSMTP();
        $m->Host = (string) env('MAIL_HOST');
        $m->Port = (int) env('MAIL_PORT');
        $m->SMTPAuth = (bool) env('MAIL_USERNAME');
        $m->Username = (string) env('MAIL_USERNAME', '');
        $m->Password = (string) env('MAIL_PASSWORD', '');
        $m->SMTPSecure = $m->Port === 465 ? 'ssl' : 'tls';
        $m->CharSet = 'UTF-8';
        $m->setFrom((string) env('MAIL_FROM_ADDRESS'), (string) env('MAIL_FROM_NAME', 'POOKIES'));
        $m->addAddress($to);
        $m->Subject = $subject;
        $m->isHTML(true);
        $m->Body = $html;
        $m->AltBody = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>|<\/p>|<\/tr>/i', "\n", $html))));
        foreach ($attachments as $a) { $m->addStringAttachment($a['data'], $a['name'], 'base64', $a['mime']); }
        $m->send();
    }

    // our own smtp client for when phpmailer isn't there
    private static function sendNative(string $to, string $subject, string $html, array $attachments): void
    {
        $host = (string) env('MAIL_HOST');
        $port = (int) env('MAIL_PORT');
        $from = (string) env('MAIL_FROM_ADDRESS');
        $fromName = (string) env('MAIL_FROM_NAME', 'POOKIES');
        $user = (string) env('MAIL_USERNAME', '');
        $pass = (string) env('MAIL_PASSWORD', '');

        $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) { throw new RuntimeException("SMTP connection failed: $errstr ($errno)"); }
        stream_set_timeout($fp, 15);

        $read = function () use ($fp): string {
            $out = '';
            while (($line = fgets($fp, 515)) !== false) {
                $out .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') { break; }
            }
            return $out;
        };
        $cmd = function (string $c, array $okCodes) use ($fp, $read): string {
            fwrite($fp, $c . "\r\n");
            $r = $read();
            if (!in_array((int) substr($r, 0, 3), $okCodes, true)) {
                throw new RuntimeException('SMTP error: ' . trim($r));
            }
            return $r;
        };

        $greet = $read();
        if ((int) substr($greet, 0, 3) !== 220) { throw new RuntimeException('SMTP greeting failed: ' . trim($greet)); }
        $domain = parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost';
        $cmd('EHLO ' . $domain, [250]);
        if ($port !== 465 && $port !== 25) {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Could not start TLS encryption.');
            }
            $cmd('EHLO ' . $domain, [250]);
        }
        if ($user !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode($pass), [235]);
        }
        $cmd('MAIL FROM:<' . $from . '>', [250]);
        $cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $cmd('DATA', [354]);

        $boundary = 'pk_' . bin2hex(random_bytes(8));
        $enc = fn(string $s): string => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $enc($fromName) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . $enc($subject),
            'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
        ];
        $body = "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($html)) . "\r\n";
        foreach ($attachments as $a) {
            $name = str_replace(['"', "\r", "\n"], '', $a['name']);
            $body .= "--$boundary\r\nContent-Type: {$a['mime']}; name=\"$name\"\r\nContent-Transfer-Encoding: base64\r\n"
                   . "Content-Disposition: attachment; filename=\"$name\"\r\n\r\n" . chunk_split(base64_encode($a['data'])) . "\r\n";
        }
        $body .= "--$boundary--";
        $data = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        $data = preg_replace('/^\./m', '..', $data); // lines starting with . get doubled (smtp thing)
        fwrite($fp, $data . "\r\n.\r\n");
        $r = $read();
        if ((int) substr($r, 0, 3) !== 250) { throw new RuntimeException('SMTP rejected message: ' . trim($r)); }
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
    }

    // the pink pookies email layout every email uses
    public static function wrap(string $title, string $contentHtml, ?string $buttonUrl = null, ?string $buttonLabel = null): string
    {
        $btn = $buttonUrl
            ? '<p style="text-align:center;margin:28px 0"><a href="' . e($buttonUrl) . '" style="background:#111;color:#fff;text-decoration:none;padding:13px 28px;border-radius:30px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-size:13px">' . e($buttonLabel ?? 'View') . '</a></p>' : '';
        return '<!DOCTYPE html><html><body style="margin:0;background:#FFF9F3;font-family:Helvetica,Arial,sans-serif;color:#3B2418">'
            . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
            . '<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:14px;overflow:hidden">'
            . '<tr><td style="background:#F5DBE4;padding:26px;text-align:center;font-size:26px;letter-spacing:.35em;font-weight:700;color:#111">POOKIES</td></tr>'
            . '<tr><td style="padding:30px 32px"><h2 style="margin:0 0 14px;color:#111;font-size:22px">' . e($title) . '</h2>'
            . $contentHtml . $btn . '</td></tr>'
            . '<tr><td style="background:#111;color:#bbb;text-align:center;padding:16px;font-size:12px">&copy; ' . date('Y') . ' POOKIES &middot; Freshly baked in Accra</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}
