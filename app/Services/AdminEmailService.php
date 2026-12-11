<?php

namespace App\Services;

class AdminEmailService extends TransactionalEmailService
{
    public function sendPasswordResetEmail(string $toEmail, string $name, string $verificationCode): bool
    {
        return $this->sendCode($toEmail, $name, $verificationCode, 'Staff password reset code', 5, true);
    }

    public function sendVerificationCode(string $toEmail, string $name, string $verificationCode): bool
    {
        return $this->sendCode($toEmail, $name, $verificationCode, 'Admin sign-in code', 5);
    }
}
