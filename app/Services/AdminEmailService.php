<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
use Config\Email as EmailConfig;

/**
 * Admin Email Service
 * Handles all email communications for Admin users
 */
class AdminEmailService
{
    protected $config;
    protected $phpMailer;

    public function __construct()
    {
        $this->config = new EmailConfig();
        $this->initializePHPMailer();
    }

    /**
     * Initialize PHPMailer with configuration
     */
    private function initializePHPMailer()
    {
        $this->phpMailer = new PHPMailer(true);
        
        try {
            // Server settings - always use SMTP
            $this->phpMailer->isSMTP();
            $this->phpMailer->Host = $this->config->SMTPHost;
            $this->phpMailer->SMTPAuth = true;
            $this->phpMailer->Username = $this->config->SMTPUser;
            $this->phpMailer->Password = $this->config->SMTPPass;
            $this->phpMailer->SMTPSecure = $this->config->SMTPCrypto === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            $this->phpMailer->Port = $this->config->SMTPPort;
            $this->phpMailer->Timeout = 10;
            
            // Content settings
            $this->phpMailer->isHTML(true);
            $this->phpMailer->CharSet = 'UTF-8';
            
            // Anti-spam headers
            $this->phpMailer->addCustomHeader('X-Mailer', 'ProdAxSys-Admin-v1.0');
            $this->phpMailer->addCustomHeader('X-Priority', '1'); // High priority for admin emails
            $this->phpMailer->addCustomHeader('X-MSMail-Priority', 'High');
            
        } catch (Exception $e) {
            log_message('error', '[ADMIN-EMAIL] PHPMailer initialization error: ' . $e->getMessage());
        }
    }

    /**
     * Send password reset email to admin
     * @param string $toEmail Admin email address
     * @param string $name Admin full name
     * @param string $verificationCode 6-digit verification code
     * @return bool Success status
     */
    public function sendPasswordResetEmail(string $toEmail, string $name, string $verificationCode): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC ProdAxSys - Admin Security');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $name);
            
            $this->phpMailer->Subject = 'Admin Password Reset Verification Code - ProdAxSys';
            $this->phpMailer->Body = $this->getPasswordResetTemplate($name, $verificationCode);
            $this->phpMailer->AltBody = $this->getPasswordResetPlainText($name, $verificationCode);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[ADMIN-EMAIL] Password reset email sent successfully to: {$toEmail}");
            } else {
                log_message('error', "[ADMIN-EMAIL] Failed to send password reset email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[ADMIN-EMAIL] PHPMailer error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send verification code email to admin
     * @param string $toEmail Admin email address
     * @param string $name Admin full name
     * @param string $verificationCode 6-digit code
     * @return bool Success status
     */
    public function sendVerificationCode(string $toEmail, string $name, string $verificationCode): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC ProdAxSys - Admin Access');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $name);
            
            $this->phpMailer->Subject = 'Admin Login Verification Code - ProdAxSys';
            $this->phpMailer->Body = $this->getVerificationCodeTemplate($name, $verificationCode);
            $this->phpMailer->AltBody = $this->getVerificationCodePlainText($name, $verificationCode);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[ADMIN-EMAIL] Verification code sent successfully to: {$toEmail}");
            } else {
                log_message('error', "[ADMIN-EMAIL] Failed to send verification code to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[ADMIN-EMAIL] PHPMailer error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * HTML template for password reset email
     */
    private function getPasswordResetTemplate(string $name, string $verificationCode): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Password Reset</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f4f4; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: 600;">
                                Password Reset Verification
                            </h1>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px;">
                                Hello <strong>{$name}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 30px 0; color: #666666; font-size: 14px; line-height: 1.6;">
                                We received a request to reset your admin account password. Enter the verification code below to proceed:
                            </p>
                            
                            <div style="background-color: #f8f9fa; border: 3px dashed #667eea; padding: 30px; margin: 30px 0; border-radius: 8px; text-align: center;">
                                <p style="margin: 0 0 15px 0; color: #333333; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">
                                    Your Verification Code
                                </p>
                                <p style="margin: 0; color: #667eea; font-size: 48px; font-weight: 700; letter-spacing: 8px; font-family: 'Courier New', monospace;">
                                    {$verificationCode}
                                </p>
                            </div>
                            
                            <p style="margin: 0 0 20px 0; color: #666666; font-size: 14px; line-height: 1.6;">
                                Enter this code on the password reset page to verify your identity and create a new password.
                            </p>
                            
                            <!-- Security Notice -->
                            <div style="background-color: #f8f9fa; border: 1px solid #dee2e6; padding: 15px; margin: 30px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #495057; font-size: 13px; font-weight: 600;">
                                    Security Notice
                                </p>
                                <p style="margin: 10px 0 0 0; color: #6c757d; font-size: 12px; line-height: 1.5;">
                                    • This code expires in 5 minutes<br>
                                    • Never share your verification code with anyone<br>
                                    • If you didn't request this reset, contact IT immediately<br>
                                    • For security, enter this code manually - do not copy/paste
                                </p>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8f9fa; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e9ecef;">
                            <p style="margin: 0 0 10px 0; color: #666666; font-size: 13px;">
                                <strong>CSPC Production and Auxiliary Services</strong>
                            </p>
                            <p style="margin: 0; color: #999999; font-size: 11px;">
                                This is an automated security email. Please do not reply.
                            </p>
                            <p style="margin: 10px 0 0 0; color: #999999; font-size: 11px;">
                                © 2025 ProdAxSys Admin Panel. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    /**
     * Plain text version for password reset email
     */
    private function getPasswordResetPlainText(string $name, string $verificationCode): string
    {
        return <<<TEXT
ADMIN PASSWORD RESET VERIFICATION

Hello {$name},

We received a request to reset your admin account password.

Your Verification Code: {$verificationCode}

Enter this code on the password reset page to proceed.

SECURITY NOTICE:
• This code expires in 5 minutes
• Never share your verification code with anyone
• If you didn't request this reset, contact IT immediately
• For security, enter this code manually - do not copy/paste

---
CSPC Production and Auxiliary Services
ProdAxSys Admin Panel
This is an automated security email. Please do not reply.
TEXT;
    }

    /**
     * HTML template for verification code email
     */
    private function getVerificationCodeTemplate(string $name, string $verificationCode): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login Verification</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f4f4; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: 600;">
                                Admin Login Verification
                            </h1>
                        </td>
                    </tr>
                    
                    <tr>
                        <td style="padding: 40px; text-align: center;">
                            <p style="margin: 0 0 30px 0; color: #333333; font-size: 16px;">
                                Hello <strong>{$name}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 30px 0; color: #666666; font-size: 14px;">
                                Your admin login verification code is:
                            </p>
                            
                            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; margin: 30px 0; border-radius: 8px;">
                                <p style="margin: 0; color: #ffffff; font-size: 36px; font-weight: 700; letter-spacing: 8px; font-family: 'Courier New', monospace;">
                                    {$verificationCode}
                                </p>
                            </div>
                            
                            <p style="margin: 30px 0 0 0; color: #999999; font-size: 12px;">
                                This code expires in 10 minutes
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <td style="background-color: #f8f9fa; padding: 20px; text-align: center; border-radius: 0 0 8px 8px;">
                            <p style="margin: 0; color: #999999; font-size: 11px;">
                                © 2025 ProdAxSys Admin Panel
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    /**
     * Plain text version for verification code email
     */
    private function getVerificationCodePlainText(string $name, string $verificationCode): string
    {
        return <<<TEXT
ADMIN LOGIN VERIFICATION

Hello {$name},

Your admin login verification code is: {$verificationCode}

This code expires in 10 minutes.

---
© 2025 ProdAxSys Admin Panel
TEXT;
    }
}
