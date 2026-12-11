<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * PHPMailer Email Configuration for PRODAXSYS
 * Updated to use PHPMailer directly for better email delivery
 */
class Email extends BaseConfig
{
    public function __construct()
    {
        parent::__construct();

        $this->transport = strtolower(trim((string) env('EMAIL_TRANSPORT', env('email.transport', $this->transport))));
        $this->fromEmail = (string) env('email.fromEmail', env('EMAIL_FROM', $this->fromEmail));
        $this->fromName = (string) env('email.fromName', env('EMAIL_FROM_NAME', $this->fromName));
        $this->replyToEmail = (string) env('email.replyToEmail', env('EMAIL_REPLY_TO', $this->replyToEmail));
        $this->replyToName = (string) env('email.replyToName', env('EMAIL_REPLY_TO_NAME', $this->replyToName));
        $this->SMTPHost = (string) env('email.SMTPHost', env('SMTP_HOST', $this->SMTPHost));
        $this->SMTPUser = (string) env('email.SMTPUser', env('SMTP_USER', $this->SMTPUser));
        $this->SMTPPass = (string) env('email.SMTPPass', env('SMTP_PASS', $this->SMTPPass));
        $this->SMTPPort = (int) env('email.SMTPPort', env('SMTP_PORT', $this->SMTPPort));
        $this->SMTPCrypto = strtolower((string) env('email.SMTPCrypto', env('SMTP_CRYPTO', $this->SMTPCrypto)));
        $this->SMTPTimeout = (int) env('email.SMTPTimeout', env('SMTP_TIMEOUT', $this->SMTPTimeout));
        $this->SMTPAuth = filter_var(env('email.SMTPAuth', env('SMTP_AUTH', $this->SMTPAuth)), FILTER_VALIDATE_BOOLEAN);
        $this->customHeaders['List-Unsubscribe'] = '<mailto:' . $this->replyToEmail . '>';
    }

    /**
     * Email Settings
     */
    public string $fromEmail  = 'cspcpaxs@zohomail.com';
    public string $fromName   = 'PRODAXSYS - CSPC';
    public string $replyToEmail = 'cspcpaxs@zohomail.com';
    public string $replyToName  = 'PRODAXSYS';
    public string $transport = 'smtp';
    
    /**
     * SMTP Configuration for PHPMailer
     */
    public string $SMTPHost = 'smtp.zoho.com';
    public string $SMTPUser = '';
    public string $SMTPPass = '';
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
        'List-Unsubscribe' => '<mailto:cspcpaxs@zohomail.com>',
        'X-Auto-Response-Suppress' => 'OOF, DR, RN, NRN',
        'Precedence' => 'bulk'
    ];
    
    /**
     * Email Templates Configuration
     */
    public array $templates = [
        'verification' => [
            'subject' => 'Your PRODAXSYS Verification Code',
            'timeout' => 600 // 10 minutes
        ],
        'password_reset' => [
            'subject' => 'Your PRODAXSYS Password Reset Code',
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
            $this->configureTransport($mail);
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
            
        } catch (\Exception $e) {
            log_message('error', 'PHPMailer configuration error: ' . $e->getMessage());
            throw $e;
        }
        
        return $mail;
    }
    
    public function configureTransport(PHPMailer $mail): void
    {
        if ($this->transport === 'mail') {
            $mail->isMail();
            return;
        }
        if ($this->transport !== 'smtp') {
            throw new \InvalidArgumentException('Unsupported email transport.');
        }

        $mail->isSMTP();
        $mail->Host = $this->SMTPHost;
        $mail->SMTPAuth = $this->SMTPAuth;
        $mail->Username = $this->SMTPUser;
        $mail->Password = preg_replace('/\s+/', '', $this->SMTPPass) ?? '';
        $mail->SMTPSecure = strtolower($this->SMTPCrypto) === 'tls'
            ? PHPMailer::ENCRYPTION_STARTTLS
            : ($this->SMTPCrypto === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : '');
        $mail->Port = $this->SMTPPort;
        $mail->Timeout = $this->SMTPTimeout;
        $mail->SMTPKeepAlive = $this->SMTPKeepAlive;
    }

    /** Validate that the selected mail transport is configured. */
    public function validate(): bool
    {
        $errors = [];
        
        if (empty($this->fromEmail) || !filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid from email address';
        }
        
        if ($this->transport === 'mail') {
            return true;
        }
        if ($this->transport !== 'smtp') {
            $errors[] = 'Unsupported email transport';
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
