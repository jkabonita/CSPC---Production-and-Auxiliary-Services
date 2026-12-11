<?php

namespace App\Services;

/** Account messages and backwards-compatible entry points for automated mail. */
class EmailService extends TransactionalEmailService
{
    public function sendStudentVerificationCode(string $toEmail, string $name, string $verificationCode): bool
    {
        return $this->sendCode($toEmail, $name, $verificationCode, 'Your sign-in code', 5);
    }

    public function sendAdminVerificationCode(string $toEmail, string $name, string $verificationCode): bool
    {
        return $this->sendCode($toEmail, $name, $verificationCode, 'Admin sign-in code', 5);
    }

    public function sendPasswordResetCode(string $toEmail, string $name, string $resetCode): bool
    {
        return $this->sendCode($toEmail, $name, $resetCode, 'Your password reset code', 10, true);
    }

    public function sendPasswordResetLinkEmail(string $toEmail, string $name, string $resetLink, string $userType = 'staff'): bool
    {
        return $this->sendResetLink($toEmail, $name, $resetLink, $userType, 60);
    }

    public function sendOrderPlacedEmail(string $toEmail, string $customerName, array $orderDetails): bool
    {
        return (new OrderEmailService($this->config))->sendOrderPlacedEmail($toEmail, $customerName, $orderDetails);
    }

    public function sendOrderCompletedEmail(string $toEmail, string $customerName, array $orderDetails): bool
    {
        return (new OrderEmailService($this->config))->sendOrderCompletedEmail($toEmail, $customerName, $orderDetails);
    }

    public function sendVehiclePassApprovedEmail(string $toEmail, string $applicantName, array $applicationDetails): bool
    {
        return (new VehiclePassEmailService($this->config))->sendVehiclePassApprovedEmail($toEmail, $applicantName, $applicationDetails);
    }

    public function sendVehiclePassRejectedEmail(string $toEmail, string $applicantName, array $applicationDetails): bool
    {
        return (new VehiclePassEmailService($this->config))->sendVehiclePassRejectedEmail($toEmail, $applicantName, $applicationDetails);
    }

    public function sendVehiclePassUnderReviewEmail(string $toEmail, string $applicantName, array $applicationDetails): bool
    {
        return (new VehiclePassEmailService($this->config))->sendVehiclePassUnderReviewEmail($toEmail, $applicantName, $applicationDetails);
    }

    public function sendVerificationCode(string $toEmail, string $name, string $verificationCode): bool
    {
        return $this->sendStudentVerificationCode($toEmail, $name, $verificationCode);
    }

    public function sendStudentPasswordResetCode(string $toEmail, string $name, string $resetCode): bool
    {
        return $this->sendPasswordResetCode($toEmail, $name, $resetCode);
    }

    public function sendOrderConfirmationEmail(string $toEmail, string $customerName, array $orderDetails): bool
    {
        return $this->sendOrderPlacedEmail($toEmail, $customerName, $orderDetails);
    }

    public function sendOrderCompletionEmail(string $toEmail, string $customerName, array $orderDetails): bool
    {
        return $this->sendOrderCompletedEmail($toEmail, $customerName, $orderDetails);
    }

    public function sendVehiclePassUpdateEmail(string $toEmail, string $applicantName, array $applicationDetails): bool
    {
        switch (strtolower($applicationDetails['status'] ?? 'under_review')) {
            case 'approved':
                return $this->sendVehiclePassApprovedEmail($toEmail, $applicantName, $applicationDetails);
            case 'rejected':
                return $this->sendVehiclePassRejectedEmail($toEmail, $applicantName, $applicationDetails);
            default:
                return $this->sendVehiclePassUnderReviewEmail($toEmail, $applicantName, $applicationDetails);
        }
    }

    /** Authenticate with the configured provider without sending a message. */
    public function testEmailConfiguration(): array
    {
        $mail = null;
        try {
            if ($this->config->transport === 'mail') {
                return ['success' => true, 'message' => 'Native mail transport configured; delivery is not tested.', 'details' => ['transport' => 'mail']];
            }
            $mail = $this->config->createPHPMailer();
            $mail->SMTPDebug = 0;
            $success = $mail->smtpConnect();
            return [
                'success' => $success,
                'message' => $success ? 'SMTP authentication succeeded; no message sent.' : 'SMTP authentication failed.',
                'details' => ['host' => $this->config->SMTPHost, 'port' => $this->config->SMTPPort, 'encryption' => $this->config->SMTPCrypto],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'SMTP configuration test failed.', 'details' => []];
        } finally {
            if ($mail !== null) {
                $mail->smtpClose();
            }
        }
    }
}
