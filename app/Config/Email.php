<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * PHPMailer Email Configuration for ProdAxSys
 * Updated to use PHPMailer directly for better email delivery
 */
class Email extends BaseConfig
{
    /**
     * Email Settings
     */
    public string $fromEmail  = 'productionandauxilaryservices@gmail.com';
    public string $fromName   = 'CSPC - Production and Auxilary Services';
    public string $replyToEmail = 'productionandauxilaryservices@gmail.com';
    public string $replyToName  = 'ProdAxSys No-Reply';
    
    /**
     * SMTP Configuration for PHPMailer
     */
    public string $SMTPHost = 'smtp.gmail.com';
    public string $SMTPUser = 'productionandauxilaryservices@gmail.com';
    public string $SMTPPass = 'gmkt cxmm nxly xeje';
    public int $SMTPPort = 587;
    public string $SMTPCrypto = 'tls'; // 'tls' or 'ssl'
    public int $SMTPTimeout = 30;
    public bool $SMTPAuth = true;
    public bool $SMTPKeepAlive = false;
    
    /**
     * PHPMailer specific settings
     */
    public string $charset = 'UTF-8';
    public string $encoding = '8bit'; // 8bit, 7bit, binary, base64, quoted-printable
    public bool $isHTML = true;
    public int $priority = 3; // 1 = High, 3 = Normal, 5 = Low
    public bool $wordWrap = true;
    public int $wrapChars = 76;
    
    /**
     * Security and Anti-spam settings
     */
    public array $customHeaders = [
        'X-Mailer' => 'CSPC - Production and Auxilary Services',
        'X-Priority' => '3',
        'X-MSMail-Priority' => 'Normal',
        'List-Unsubscribe' => '<mailto:productionandauxilaryservices@gmail.com>',
        'X-Auto-Response-Suppress' => 'OOF, DR, RN, NRN',
        'Precedence' => 'bulk'
    ];
    
    /**
     * Email Templates Configuration
     */
    public array $templates = [
        'verification' => [
            'subject' => 'Your ProdAxSys Verification Code',
            'timeout' => 600 // 10 minutes
        ],
        'password_reset' => [
            'subject' => 'Your ProdAxSys Password Reset Code', 
            'timeout' => 600 // 10 minutes
        ]
    ];
    
    /**
     * Rate limiting and batch settings
     */
    public int $maxEmailsPerHour = 100;
    public int $batchSize = 10;
    public int $batchDelay = 1; // seconds between batches
    
    /**
     * Logging configuration
     */
    public bool $enableLogging = true;
    public string $logLevel = 'info'; // debug, info, warning, error
    
    /**
     * Development/Testing settings
     */
    public bool $testMode = false;
    public string $testEmail = 'test@example.com';
    
    /**
     * Legacy CodeIgniter Email compatibility (deprecated)
     * These are kept for backward compatibility but not used with PHPMailer
     */
    public string $userAgent = 'CodeIgniter';
    public string $protocol = 'smtp';
    public string $mailPath = '/usr/sbin/sendmail';
    public string $mailType = 'html';
    public bool $validate = false;
    public string $CRLF = "\r\n";
    public string $newline = "\r\n";
    public bool $BCCBatchMode = false;
    public int $BCCBatchSize = 200;
    public bool $DSN = false;
    public string $recipients = '';
    
    /**
     * Get PHPMailer instance with this configuration
     */
    public function createPHPMailer(): PHPMailer
    {
        $mail = new PHPMailer(true);
        
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = $this->SMTPHost;
            $mail->SMTPAuth = $this->SMTPAuth;
            $mail->Username = $this->SMTPUser;
            $mail->Password = $this->SMTPPass;
            $mail->SMTPSecure = $this->SMTPCrypto === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = $this->SMTPPort;
            $mail->Timeout = $this->SMTPTimeout;
            $mail->SMTPKeepAlive = $this->SMTPKeepAlive;
            
            // Content settings
            $mail->isHTML($this->isHTML);
            $mail->CharSet = $this->charset;
            $mail->Encoding = $this->encoding;
            $mail->Priority = $this->priority;
            $mail->WordWrap = $this->wordWrap ? $this->wrapChars : 0;
            
            // Default sender
            $mail->setFrom($this->fromEmail, $this->fromName);
            $mail->addReplyTo($this->replyToEmail, $this->replyToName);
            
            // Add custom headers
            foreach ($this->customHeaders as $name => $value) {
                $mail->addCustomHeader($name, $value);
            }
            
            // Security settings
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ];
            
        } catch (\Exception $e) {
            log_message('error', 'PHPMailer configuration error: ' . $e->getMessage());
            throw $e;
        }
        
        return $mail;
    }
    
    /**
     * Validate email configuration
     */
    public function validate(): bool
    {
        $errors = [];
        
        if (empty($this->fromEmail) || !filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid from email address';
        }
        
        if (empty($this->SMTPHost)) {
            $errors[] = 'SMTP host is required';
        }
        
        if (empty($this->SMTPUser)) {
            $errors[] = 'SMTP username is required';
        }
        
        if (empty($this->SMTPPass)) {
            $errors[] = 'SMTP password is required';
        }
        
        if (!in_array($this->SMTPPort, [25, 465, 587, 2525])) {
            $errors[] = 'Invalid SMTP port';
        }
        
        if (!in_array($this->SMTPCrypto, ['tls', 'ssl', ''])) {
            $errors[] = 'Invalid SMTP encryption type';
        }
        
        if (!empty($errors)) {
            log_message('error', 'Email configuration validation failed: ' . implode(', ', $errors));
            return false;
        }
        
        return true;
    }

    public string $SMTPAuthMethod = 'login';
}