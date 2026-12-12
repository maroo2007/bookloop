<?php
namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Wraps PHPMailer. With no SMTP_HOST configured, emails are written to
 * storage/mail.log instead of failing (spec §3).
 */
class MailService
{
    public function sendEmail(string $to, string $subject, string $body): bool
    {
        if (!defined('SMTP_HOST') || SMTP_HOST === '' || !class_exists(PHPMailer::class)) {
            return $this->writeToLog($to, $subject, $body);
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->Port = SMTP_PORT;
        $mail->SMTPAuth = SMTP_USER !== '';
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        if (SMTP_SECURE !== '') {
            $mail->SMTPSecure = SMTP_SECURE;
        }
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = trim(html_entity_decode(strip_tags($body)));
        return $mail->send();
    }

    private function writeToLog(string $to, string $subject, string $body): bool
    {
        $file = dirname(__DIR__, 2) . '/storage/mail.log';
        $body = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2: $1', $body); // keep links readable
        $text = preg_replace("/[ \t]+/", ' ', trim(html_entity_decode(strip_tags($body))));
        $text = preg_replace("/\n\s*\n+/", "\n", $text);
        $entry = sprintf(
            "==== %s ====\nTo: %s\nSubject: %s\n\n%s\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $text
        );
        return file_put_contents($file, $entry, FILE_APPEND | LOCK_EX) !== false;
    }
}
