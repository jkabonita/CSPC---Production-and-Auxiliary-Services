<?php

namespace App\Services;

use Config\Email as EmailConfig;

/** Shared transport and message lifecycle for account, receipt and status emails. */
abstract class TransactionalEmailService
{
    protected EmailConfig $config;

    public function __construct(?EmailConfig $config = null)
    {
        $this->config = $config ?? new EmailConfig();
    }

    protected function deliver(string $to, string $name, array $message, array $images = []): bool
    {
        try {
            // A fresh instance prevents recipients, QR codes and reset codes leaking between sends.
            $mail = $this->config->createPHPMailer();
            $mail->addAddress($to, $name);
            $message['name'] = $name;
            $message['reply_to'] = $this->config->replyToEmail;
            $message['logos'] = [];
            // RFC 2392 Content-IDs use unique addr-spec values. Bare, reused IDs
            // can be treated as detached attachments instead of HTML resources.
            $imageNamespace = bin2hex(random_bytes(12)) . '@prodaxsys.wasmer.app';
            foreach (['cspc', 'paxs'] as $brand) {
                $path = FCPATH . 'images/branding/email-' . $brand . '-96.png';
                if (is_file($path) && is_readable($path)) {
                    $cid = $brand . '.' . $imageNamespace;
                    $mail->addEmbeddedImage($path, $cid, $brand . '.png', 'base64', 'image/png', 'inline');
                    $message['logos'][$brand] = 'cid:' . $cid;
                }
            }
            foreach ($images as $label => $path) {
                if (is_string($path) && is_file($path) && is_readable($path)) {
                    $cid = $label . '.' . $imageNamespace;
                    $mail->addEmbeddedImage($path, $cid, $label . '.png', 'base64', 'image/png', 'inline');
                    $message['qr'] = 'cid:' . $cid;
                }
            }
            $content = TransactionalEmailTemplate::render($message);
            $mail->Subject = preg_replace('/[\r\n]+/', ' ', $message['subject'] ?? $message['title']);
            $mail->Body = $content['html'];
            $mail->AltBody = $content['text'];
            $sent = $mail->send();
            log_message($sent ? 'info' : 'error', '[EMAIL] ' . static::class . ($sent ? ' message accepted by transport' : ' message rejected by transport'));
            return $sent;
        } catch (\Throwable $e) {
            // Do not log message bodies, verification codes, tokens or SMTP credentials.
            log_message('error', '[EMAIL] ' . static::class . ' delivery failed (' . get_class($e) . ')');
            return false;
        }
    }

    protected function sendCode(string $to, string $name, string $code, string $title, int $minutes, bool $reset = false): bool
    {
        return $this->deliver($to, $name, [
            'subject' => $title . ' - PRODAXSYS', 'title' => $title,
            'intro' => $reset ? 'Use the code below to reset your PRODAXSYS password.' : 'Use the code below to finish signing in to PRODAXSYS.',
            'code' => $code, 'code_label' => $reset ? 'Password reset code' : 'Sign-in code',
            'note' => 'This code expires in ' . $minutes . ' minutes. Do not share it with anyone. If you did not request it, you can ignore this email.',
        ]);
    }

    protected function sendResetLink(string $to, string $name, string $link, string $role, int $minutes): bool
    {
        if (TransactionalEmailTemplate::safeUrl($link) === '') {
            return false;
        }
        return $this->deliver($to, $name, [
            'subject' => 'Reset your PRODAXSYS password', 'title' => 'Reset your password',
            'intro' => 'We received a password reset request for your ' . $role . ' account.',
            'action' => ['label' => 'Reset password', 'url' => $link],
            'note' => 'This link expires in ' . $minutes . ' minutes. If you did not request a password reset, ignore this email. Your password will stay the same.',
        ]);
    }
}
