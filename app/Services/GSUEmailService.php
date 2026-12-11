<?php

namespace App\Services;

class GSUEmailService extends TransactionalEmailService
{
    public function sendPasswordResetEmail(string $toEmail, string $name, string $resetToken, string $resetLink): bool
    {
        return $this->sendResetLink($toEmail, $name, $resetLink, 'GSU', 30);
    }
}
