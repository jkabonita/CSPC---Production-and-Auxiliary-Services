<?php

namespace App\Services;

class CashierEmailService extends TransactionalEmailService
{
    public function sendPasswordResetEmail(string $toEmail, string $name, string $resetToken, string $resetLink): bool
    {
        return $this->sendResetLink($toEmail, $name, $resetLink, 'cashier', 30);
    }
}
