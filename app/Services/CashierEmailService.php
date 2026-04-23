<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
use Config\Email as EmailConfig;

/**
 * Cashier Email Service
 * Handles all email communications for Cashier users
 */
class CashierEmailService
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
            $this->phpMailer->addCustomHeader('X-Mailer', 'ProdAxSys-Cashier-v1.0');
            $this->phpMailer->addCustomHeader('X-Priority', '2'); // Normal priority
            $this->phpMailer->addCustomHeader('X-MSMail-Priority', 'Normal');
            
        } catch (Exception $e) {
            log_message('error', '[CASHIER-EMAIL] PHPMailer initialization error: ' . $e->getMessage());
        }
    }

    /**
     * Send password reset email to cashier
     * @param string $toEmail Cashier email address
     * @param string $name Cashier full name
     * @param string $resetToken Password reset token
     * @param string $resetLink Full reset link URL
     * @return bool Success status
     */
    public function sendPasswordResetEmail(string $toEmail, string $name, string $resetToken, string $resetLink): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC ProdAxSys - Cashier Access');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $name);
            
            $this->phpMailer->Subject = 'Cashier Password Reset Request - ProdAxSys';
            $this->phpMailer->Body = $this->getPasswordResetTemplate($name, $resetToken, $resetLink);
            $this->phpMailer->AltBody = $this->getPasswordResetPlainText($name, $resetToken, $resetLink);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[CASHIER-EMAIL] Password reset email sent successfully to: {$toEmail}");
            } else {
                log_message('error', "[CASHIER-EMAIL] Failed to send password reset email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[CASHIER-EMAIL] PHPMailer error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * HTML template for password reset email
     */
    private function getPasswordResetTemplate(string $name, string $resetToken, string $resetLink): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Password Reset</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f4f4; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: 600;">
                                🔐 Cashier Password Reset
                            </h1>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px;">
                                Hello <strong>{$name}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px 0; color: #666666; font-size: 14px; line-height: 1.6;">
                                We received a request to reset your cashier account password.
                            </p>
                            
                            <div style="background-color: #f0fdf4; border-left: 4px solid #10b981; padding: 20px; margin: 30px 0; border-radius: 4px;">
                                <p style="margin: 0 0 10px 0; color: #333333; font-size: 14px; font-weight: 600;">
                                    Your Password Reset Token:
                                </p>
                                <p style="margin: 0; color: #10b981; font-size: 24px; font-weight: 700; letter-spacing: 2px; font-family: 'Courier New', monospace;">
                                    {$resetToken}
                                </p>
                            </div>
                            
                            <p style="margin: 0 0 30px 0; color: #666666; font-size: 14px; line-height: 1.6;">
                                Click the button below to reset your password:
                            </p>
                            
                            <div style="text-align: center; margin: 30px 0;">
                                <a href="{$resetLink}" style="display: inline-block; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 6px; font-size: 16px; font-weight: 600; box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);">
                                    Reset Cashier Password
                                </a>
                            </div>
                            
                            <p style="margin: 30px 0 10px 0; color: #999999; font-size: 12px; line-height: 1.5;">
                                Or copy and paste this link into your browser:
                            </p>
                            <p style="margin: 0; color: #10b981; font-size: 12px; word-break: break-all;">
                                {$resetLink}
                            </p>
                            
                            <!-- Security Notice -->
                            <div style="background-color: #dbeafe; border: 1px solid #3b82f6; padding: 15px; margin: 30px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #1e40af; font-size: 13px; font-weight: 600;">
                                    ℹ️ Important Information
                                </p>
                                <p style="margin: 10px 0 0 0; color: #1e40af; font-size: 12px; line-height: 1.5;">
                                    • This token expires in 30 minutes<br>
                                    • If you didn't request this reset, contact your administrator<br>
                                    • Keep your credentials secure and confidential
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
                                Cashier Portal - This is an automated email. Please do not reply.
                            </p>
                            <p style="margin: 10px 0 0 0; color: #999999; font-size: 11px;">
                                © 2025 ProdAxSys. All rights reserved.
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
    private function getPasswordResetPlainText(string $name, string $resetToken, string $resetLink): string
    {
        return <<<TEXT
CASHIER PASSWORD RESET REQUEST

Hello {$name},

We received a request to reset your cashier account password.

Your Password Reset Token: {$resetToken}

To reset your password, visit: {$resetLink}

IMPORTANT:
• This token expires in 30 minutes
• If you didn't request this reset, contact your administrator
• Keep your credentials secure and confidential

---
CSPC Production and Auxiliary Services
Cashier Portal
This is an automated email. Please do not reply.
TEXT;
    }
}
