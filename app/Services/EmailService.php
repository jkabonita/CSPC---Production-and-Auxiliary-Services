<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
use Config\Email as EmailConfig;

class EmailService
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
            
            // Set timeout
            $this->phpMailer->Timeout = 10;
            
            // SSL options for compatibility
            $this->phpMailer->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ];
            
            log_message('info', '[EMAIL-SERVICE] Using SMTP: ' . $this->config->SMTPHost . ':' . $this->config->SMTPPort);
            
            // Content settings
            $this->phpMailer->isHTML(true);
            $this->phpMailer->CharSet = 'UTF-8';
            
            // Anti-spam headers
            $this->phpMailer->addCustomHeader('X-Mailer', 'ProdAxSys-v1.0');
            $this->phpMailer->addCustomHeader('X-Priority', '3');
            $this->phpMailer->addCustomHeader('X-MSMail-Priority', 'Normal');
            $this->phpMailer->addCustomHeader('List-Unsubscribe', '<mailto:productionandauxilaryservices@gmail.com>');
            
        } catch (Exception $e) {
            log_message('error', '[EMAIL-SERVICE] PHPMailer initialization error: ' . $e->getMessage());
        }
    }

    // ================================
    // VERIFICATION CODE FUNCTIONS
    // ================================

    /**
     * Send verification code for student login
     */
    public function sendStudentVerificationCode(string $toEmail, string $name, string $verificationCode): bool
    {
        return $this->sendVerificationEmail($toEmail, $name, $verificationCode, 'student_login');
    }

    /**
     * Send verification code for admin login
     */
    public function sendAdminVerificationCode(string $toEmail, string $name, string $verificationCode): bool
    {
        return $this->sendVerificationEmail($toEmail, $name, $verificationCode, 'admin_login');
    }

    /**
     * Send password reset code
     */
    public function sendPasswordResetCode(string $toEmail, string $name, string $resetCode): bool
    {
        return $this->sendVerificationEmail($toEmail, $name, $resetCode, 'password_reset');
    }

    /**
     * Generic verification email sender
     */
    private function sendVerificationEmail(string $toEmail, string $name, string $code, string $type): bool
    {
        try {
            log_message('info', "[EMAIL-SERVICE] Attempting to send {$type} email to: {$toEmail}");
            
            // Re-initialize PHPMailer to ensure fresh state
            $this->initializePHPMailer();
            
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            $this->phpMailer->clearCustomHeaders();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $name);
            
            $subjects = [
                'student_login' => 'Your ProdAxSys Login Code',
                'admin_login' => 'Your ProdAxSys Admin Login Code',
                'password_reset' => 'Your ProdAxSys Password Reset Code'
            ];
            
            $this->phpMailer->Subject = $subjects[$type] ?? $subjects['student_login'];
            $this->phpMailer->Body = $this->getVerificationTemplate($name, $code, $toEmail, $type);
            $this->phpMailer->AltBody = $this->getVerificationPlainText($name, $code, $type);
            
            log_message('info', "[EMAIL-SERVICE] Sending email with subject: {$this->phpMailer->Subject}");
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[EMAIL-SERVICE] SUCCESS: " . ucwords(str_replace('_', ' ', $type)) . " verification code sent to: {$toEmail}");
                log_message('info', "[EMAIL-SERVICE] Subject: {$this->phpMailer->Subject}");
                log_message('info', "[EMAIL-SERVICE] Recipient: {$name} <{$toEmail}>");
            } else {
                log_message('error', "[EMAIL-SERVICE] FAILED: Send " . str_replace('_', ' ', $type) . " verification code to: {$toEmail}");
                log_message('error', "[EMAIL-SERVICE] PHPMailer Error: " . $this->phpMailer->ErrorInfo);
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[EMAIL-SERVICE] EXCEPTION: " . $e->getMessage());
            log_message('error', "[EMAIL-SERVICE] Stack trace: " . $e->getTraceAsString());
            return false;
        }
    }

    // ================================
    // ORDER FUNCTIONS
    // ================================

    /**
     * Send order placed confirmation email
     */
    public function sendOrderPlacedEmail(string $toEmail, string $customerName, array $orderDetails): bool
    {
        return $this->sendOrderEmail($toEmail, $customerName, $orderDetails, 'order_placed');
    }

    /**
     * Send order completed notification email
     */
    public function sendOrderCompletedEmail(string $toEmail, string $customerName, array $orderDetails): bool
    {
        return $this->sendOrderEmail($toEmail, $customerName, $orderDetails, 'order_completed');
    }

    /**
     * Generic order email sender
     */
    private function sendOrderEmail(string $toEmail, string $customerName, array $orderDetails, string $type): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $customerName);
            
            $subjects = [
                'order_placed' => 'Order Confirmation - ProdAxSys',
                'order_completed' => 'Order Completed - ProdAxSys'
            ];
            
            $this->phpMailer->Subject = $subjects[$type] ?? $subjects['order_placed'];
            $this->phpMailer->Body = $this->getOrderTemplate($customerName, $orderDetails, $toEmail, $type);
            $this->phpMailer->AltBody = $this->getOrderPlainText($customerName, $orderDetails, $type);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[EMAIL-SERVICE] SUCCESS: " . ucwords(str_replace('_', ' ', $type)) . " email sent to: {$toEmail}");
                log_message('info', "[EMAIL-SERVICE] Order: {$orderDetails['order_number']}");
                log_message('info', "[EMAIL-SERVICE] Subject: {$this->phpMailer->Subject}");
                log_message('info', "[EMAIL-SERVICE] Recipient: {$customerName} <{$toEmail}>");
            } else {
                log_message('error', "[EMAIL-SERVICE] FAILED: Send " . str_replace('_', ' ', $type) . " email to: {$toEmail}");
                log_message('error', "[EMAIL-SERVICE] Error: " . $this->phpMailer->ErrorInfo);
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "PHPMailer error: " . $e->getMessage());
            return false;
        }
    }

    // ================================
    // VEHICLE PASS FUNCTIONS
    // ================================

    /**
     * Send vehicle pass approved email
     */
    public function sendVehiclePassApprovedEmail(string $toEmail, string $applicantName, array $applicationDetails): bool
    {
        return $this->sendVehiclePassEmail($toEmail, $applicantName, $applicationDetails, 'approved');
    }

    /**
     * Send vehicle pass rejected email
     */
    public function sendVehiclePassRejectedEmail(string $toEmail, string $applicantName, array $applicationDetails): bool
    {
        return $this->sendVehiclePassEmail($toEmail, $applicantName, $applicationDetails, 'rejected');
    }

    /**
     * Send vehicle pass under review email
     */
    public function sendVehiclePassUnderReviewEmail(string $toEmail, string $applicantName, array $applicationDetails): bool
    {
        return $this->sendVehiclePassEmail($toEmail, $applicantName, $applicationDetails, 'under_review');
    }

    /**
     * Generic vehicle pass email sender
     */
    private function sendVehiclePassEmail(string $toEmail, string $applicantName, array $applicationDetails, string $status): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $applicantName);
            
            $subjects = [
                'approved' => 'Vehicle Pass Approved - ProdAxSys',
                'rejected' => 'Vehicle Pass Application Update - ProdAxSys',
                'under_review' => 'Vehicle Pass Under Review - ProdAxSys'
            ];
            
            $this->phpMailer->Subject = $subjects[$status] ?? $subjects['under_review'];
            $this->phpMailer->Body = $this->getVehiclePassTemplate($applicantName, $applicationDetails, $toEmail, $status);
            $this->phpMailer->AltBody = $this->getVehiclePassPlainText($applicantName, $applicationDetails, $status);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[EMAIL-SERVICE] SUCCESS: Vehicle pass {$status} email sent to: {$toEmail}");
                log_message('info', "[EMAIL-SERVICE] Application: {$applicationDetails['application_number']}");
                log_message('info', "[EMAIL-SERVICE] Subject: {$this->phpMailer->Subject}");
                log_message('info', "[EMAIL-SERVICE] Recipient: {$applicantName} <{$toEmail}>");
            } else {
                log_message('error', "[EMAIL-SERVICE] FAILED: Send vehicle pass {$status} email to: {$toEmail}");
                log_message('error', "[EMAIL-SERVICE] Error: " . $this->phpMailer->ErrorInfo);
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "PHPMailer error: " . $e->getMessage());
            return false;
        }
    }

    // ================================
    // TEMPLATE GENERATORS
    // ================================

    /**
     * Generate verification email template
     */
    private function getVerificationTemplate(string $name, string $code, string $email, string $type): string
    {
        $currentTime = date('F j, Y \a\t g:i A');
        
        $config = [
            'student_login' => [
                'title' => 'Student Login Verification',
                'subject' => 'Complete your student login',
                'message' => 'Use this code to complete your login to ProdAxSys Student Portal. This code expires in 5 minutes.',
                'expiry' => '5 minutes',
                'gradient' => 'from-blue-600 to-indigo-600'
            ],
            'admin_login' => [
                'title' => 'Admin Login Verification', 
                'subject' => 'Complete your admin login',
                'message' => 'Use this code to complete your login to ProdAxSys Admin Panel. This code expires in 5 minutes.',
                'expiry' => '5 minutes',
                'gradient' => 'from-red-600 to-orange-600'
            ],
            'password_reset' => [
                'title' => 'Password Reset Verification',
                'subject' => 'Reset your password securely', 
                'message' => 'Use this code to reset your ProdAxSys password. This code expires in 10 minutes.',
                'expiry' => '10 minutes',
                'gradient' => 'from-purple-600 to-indigo-600'
            ]
        ];
        
        $ctx = $config[$type] ?? $config['student_login'];
        
        return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>{$ctx['title']} - ProdAxSys</title>
    <script src='https://cdn.tailwindcss.com'></script>
</head>
<body style='margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, \"Helvetica Neue\", Arial, sans-serif; background-color: #f3f4f6;'>
    <div style='min-height: 100vh; padding: 2rem 1rem;'>
        <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden;'>
            
            <!-- Header -->
            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 48px 32px; text-align: center; position: relative;'>
                <div style='position: absolute; inset: 0; background-color: rgba(0, 0, 0, 0.1);'></div>
                <div style='position: relative; z-index: 10;'>
                    <div style='display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;'>
                        <div style='background-color: rgba(255, 255, 255, 0.2); border-radius: 50%; padding: 12px; backdrop-filter: blur(4px);'>
                            <svg style='width: 32px; height: 32px; color: #ffffff;' fill='currentColor' viewBox='0 0 20 20'>
                                <path d='M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z'/>
                                <path d='M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z'/>
                            </svg>
                        </div>
                    </div>
                    <h1 style='margin: 0; color: #ffffff; font-size: 32px; font-weight: 700; letter-spacing: -0.5px;'>ProdAxSys</h1>
                    <p style='margin: 8px 0 0 0; color: rgba(255, 255, 255, 0.9); font-size: 18px; font-weight: 500;'>{$ctx['subject']}</p>
                    <div style='margin-top: 8px; color: rgba(255, 255, 255, 0.8); font-size: 14px;'>CSPC Production and Auxiliary Services</div>
                </div>
            </div>
            
            <!-- Content -->
            <div style='padding: 48px 32px;'>
                <h2 style='margin: 0 0 16px 0; text-align: center; font-size: 24px; font-weight: 600; color: #111827;'>Hello {$name},</h2>
                <p style='margin: 0 0 32px 0; text-align: center; font-size: 16px; color: #6b7280; line-height: 1.6; max-width: 480px; margin-left: auto; margin-right: auto;'>{$ctx['message']}</p>
                
                <!-- Verification Code Box -->
                <div style='background: linear-gradient(135deg, #f9fafb 0%, #ffffff 100%); border: 2px dashed #e5e7eb; border-radius: 16px; padding: 32px; text-align: center; margin-bottom: 32px; position: relative;'>
                    <div style='position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background-color: #ffffff; padding: 4px 16px; border-radius: 9999px; font-size: 14px; font-weight: 500; color: #6b7280; border: 1px solid #e5e7eb;'>
                        Verification Code
                    </div>
                    <div style='background-color: #ffffff; border-radius: 12px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #f3f4f6; margin-top: 16px;'>
                        <div style='font-size: 48px; font-weight: 700; color: #6366f1; font-family: \"Courier New\", monospace; letter-spacing: 8px; margin-bottom: 12px;'>{$code}</div>
                        <div style='display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px; color: #9ca3af;'>
                            <svg style='width: 16px; height: 16px;' fill='currentColor' viewBox='0 0 20 20'>
                                <path fill-rule='evenodd' d='M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z' clip-rule='evenodd'/>
                            </svg>
                            <span>Expires in {$ctx['expiry']}</span>
                        </div>
                    </div>
                </div>
                
                <!-- Security Notice -->
                <div style='background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 32px;'>
                    <div style='display: flex; gap: 12px;'>
                        <div style='flex-shrink: 0;'>
                            <div style='background-color: #f3f4f6; border-radius: 50%; padding: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;'>
                                <svg style='width: 20px; height: 20px; color: #6b7280;' fill='currentColor' viewBox='0 0 20 20'>
                                    <path fill-rule='evenodd' d='M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z' clip-rule='evenodd'/>
                                </svg>
                            </div>
                        </div>
                        <div style='flex: 1;'>
                            <h3 style='margin: 0 0 4px 0; font-size: 14px; font-weight: 600; color: #374151;'>Security Notice</h3>
                            <p style='margin: 0; font-size: 14px; color: #6b7280; line-height: 1.5;'>
                                This code is for your account security. <strong>Never share this code with anyone.</strong> If you did not request this, please ignore this email and contact our support team immediately.
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Support Information -->
                <div style='background-color: #ecfdf5; border: 1px solid: #d1fae5; border-radius: 12px; padding: 20px;'>
                    <div style='display: flex; gap: 12px;'>
                        <div style='flex-shrink: 0;'>
                            <div style='background-color: #d1fae5; border-radius: 50%; padding: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;'>
                                <svg style='width: 20px; height: 20px; color: #059669;' fill='currentColor' viewBox='0 0 20 20'>
                                    <path d='M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z'/>
                                    <path d='M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z'/>
                                </svg>
                            </div>
                        </div>
                        <div style='flex: 1;'>
                            <p style='margin: 0 0 4px 0; font-size: 14px; font-weight: 600; color: #065f46;'>Need assistance?</p>
                            <p style='margin: 0; font-size: 14px; color: #047857;'>Contact support at <a href='mailto:productionandauxilaryservices@gmail.com' style='color: #059669; text-decoration: underline; font-weight: 500;'>productionandauxilaryservices@gmail.com</a></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div style='background: linear-gradient(to right, #f9fafb, #f3f4f6); padding: 32px; text-align: center; border-top: 1px solid #e5e7eb;'>
                <div style='color: #111827; font-weight: 700; font-size: 20px; margin-bottom: 8px;'>ProdAxSys</div>
                <div style='color: #374151; font-weight: 500; font-size: 14px; margin-bottom: 4px;'>Production and Auxiliary Services System</div>
                <div style='color: #6b7280; font-size: 14px; margin-bottom: 12px;'>Camarines Sur Polytechnic Colleges</div>
                <div style='color: #9ca3af; font-size: 12px; line-height: 1.5;'>
                    <p style='margin: 0 0 4px 0;'>This is an automated message from ProdAxSys. Please do not reply to this email.</p>
                    <p style='margin: 0;'>Sent on {$currentTime} (Philippine Time)</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>";
    }

    /**
     * Generate order email template
     */
    private function getOrderTemplate(string $customerName, array $orderDetails, string $email, string $type): string
    {
        $currentTime = date('F j, Y \a\t g:i A');
        $orderNumber = $orderDetails['order_number'] ?? 'N/A';
        $orderDate = $orderDetails['order_date'] ?? date('Y-m-d H:i:s');
        $totalAmount = $orderDetails['total_amount'] ?? 0;
        $items = $orderDetails['items'] ?? [];
        $pickupLocation = $orderDetails['pickup_location'] ?? 'CSPC Campus Store';
        
        $config = [
            'order_placed' => [
                'title' => 'Order Confirmation',
                'subject' => 'Your order has been confirmed',
                'message' => 'Thank you for your order! We have received your order and it is being processed. You will receive another email when your order is ready for pickup.',
                'status' => 'Order Confirmed',
                'gradient' => 'from-green-600 to-emerald-600',
                'action_text' => 'We are processing your order'
            ],
            'order_completed' => [
                'title' => 'Order Ready for Pickup',
                'subject' => 'Your order is ready for pickup',
                'message' => 'Great news! Your order has been completed and is ready for pickup. Please visit our store at your earliest convenience.',
                'status' => 'Ready for Pickup',
                'gradient' => 'from-blue-600 to-indigo-600',
                'action_text' => 'Your order is ready'
            ]
        ];
        
        $ctx = $config[$type] ?? $config['order_placed'];
        
        // Generate items list HTML
        $itemsHtml = '';
        if (!empty($items)) {
            $itemsHtml = "<div style='margin-top: 16px; border-top: 1px solid #e5e7eb; padding-top: 16px;'>";
            foreach ($items as $item) {
                $itemName = htmlspecialchars($item['name'] ?? 'Unknown Item');
                $itemQty = $item['quantity'] ?? 1;
                $itemPrice = $item['price'] ?? 0;
                $itemTotal = $itemQty * $itemPrice;
                
                $itemsHtml .= "<div style='display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f3f4f6;'>";
                $itemsHtml .= "<div style='flex: 1;'><span style='font-weight: 500; color: #111827;'>{$itemName}</span><br><span style='font-size: 14px; color: #6b7280;'>Quantity: {$itemQty}</span></div>";
                $itemsHtml .= "<div style='text-align: right;'><span style='font-weight: 600; color: #111827;'>₱" . number_format($itemTotal, 2) . "</span></div>";
                $itemsHtml .= "</div>";
            }
            $itemsHtml .= "</div>";
        }
        
        return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>{$ctx['title']} - ProdAxSys</title>
</head>
<body style='margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, \"Helvetica Neue\", Arial, sans-serif; background-color: #f3f4f6;'>
    <div style='min-height: 100vh; padding: 2rem 1rem;'>
        <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden;'>
            
            <!-- Header -->
            <div style='background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 48px 32px; text-align: center; position: relative;'>
                <div style='position: absolute; inset: 0; background-color: rgba(0, 0, 0, 0.1);'></div>
                <div style='position: relative; z-index: 10;'>
                    <h1 style='margin: 0; color: #ffffff; font-size: 32px; font-weight: 700; letter-spacing: -0.5px;'>ProdAxSys</h1>
                    <p style='margin: 8px 0 0 0; color: rgba(255, 255, 255, 0.9); font-size: 18px; font-weight: 500;'>{$ctx['subject']}</p>
                    <div style='margin-top: 8px; color: rgba(255, 255, 255, 0.8); font-size: 14px;'>CSPC Campus Store</div>
                </div>
            </div>
            
            <!-- Content -->
            <div style='padding: 48px 32px;'>
                <h2 style='margin: 0 0 16px 0; text-align: center; font-size: 24px; font-weight: 600; color: #111827;'>Hello {$customerName},</h2>
                <p style='margin: 0 0 32px 0; text-align: center; font-size: 16px; color: #6b7280; line-height: 1.6; max-width: 480px; margin-left: auto; margin-right: auto;'>{$ctx['message']}</p>
                
                <!-- Order Status Box -->
                <div style='background: linear-gradient(135deg, #f9fafb 0%, #ffffff 100%); border: 2px dashed #d1fae5; border-radius: 16px; padding: 32px; text-align: center; margin-bottom: 32px; position: relative;'>
                    <div style='position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background-color: #ffffff; padding: 4px 16px; border-radius: 9999px; font-size: 14px; font-weight: 500; color: #6b7280; border: 1px solid #e5e7eb;'>
                        Order Status
                    </div>
                    <div style='background-color: #ffffff; border-radius: 12px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #f3f4f6; margin-top: 16px;'>
                        <div style='font-size: 28px; font-weight: 700; color: #059669; margin-bottom: 8px;'>{$ctx['status']}</div>
                        <div style='color: #6b7280; margin-bottom: 16px;'>{$ctx['action_text']}</div>
                        <div style='font-size: 14px; color: #9ca3af;'>
                            <p style='margin: 4px 0;'><strong>Order #:</strong> {$orderNumber}</p>
                            <p style='margin: 4px 0;'><strong>Order Date:</strong> " . date('M d, Y g:i A', strtotime($orderDate)) . "</p>
                        </div>
                    </div>
                </div>
                
                <!-- Order Details -->
                <div style='background-color: #eff6ff; border: 1px solid #dbeafe; border-radius: 12px; padding: 24px; margin-bottom: 32px;'>
                    <h3 style='margin: 0 0 16px 0; font-size: 16px; font-weight: 600; color: #1e40af;'>Order Details</h3>
                    {$itemsHtml}
                    <div style='margin-top: 16px; padding-top: 16px; border-top: 2px solid #bfdbfe;'>
                        <div style='display: flex; justify-content: space-between; align-items: center;'>
                            <span style='font-size: 18px; font-weight: 700; color: #1e3a8a;'>Total Amount:</span>
                            <span style='font-size: 24px; font-weight: 700; color: #1e3a8a;'>₱" . number_format($totalAmount, 2) . "</span>
                        </div>
                    </div>
                </div>
                
                <!-- Pickup Information -->
                <div style='background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 32px;'>
                    <div style='display: flex; gap: 12px;'>
                        <div style='flex-shrink: 0;'>
                            <div style='background-color: #f3f4f6; border-radius: 50%; padding: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;'>
                                <svg style='width: 20px; height: 20px; color: #6b7280;' fill='currentColor' viewBox='0 0 20 20'>
                                    <path fill-rule='evenodd' d='M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z' clip-rule='evenodd'/>
                                </svg>
                            </div>
                        </div>
                        <div style='flex: 1;'>
                            <h3 style='margin: 0 0 4px 0; font-size: 14px; font-weight: 600; color: #374151;'>Pickup Location</h3>
                            <p style='margin: 0; font-size: 14px; color: #6b7280; line-height: 1.5;'>
                                <strong>{$pickupLocation}</strong><br>
                                Please bring a valid ID when picking up your order.<br>
                                Store Hours: Monday - Friday, 8:00 AM - 5:00 PM
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Support Information -->
                <div style='background-color: #ecfdf5; border: 1px solid #d1fae5; border-radius: 12px; padding: 20px;'>
                    <p style='margin: 0 0 4px 0; font-size: 14px; font-weight: 600; color: #065f46;'>Need assistance?</p>
                    <p style='margin: 0; font-size: 14px; color: #047857;'>Contact support at <a href='mailto:productionandauxilaryservices@gmail.com' style='color: #059669; text-decoration: underline; font-weight: 500;'>productionandauxilaryservices@gmail.com</a></p>
                </div>
            </div>
            
            <!-- Footer -->
            <div style='background: linear-gradient(to right, #f9fafb, #f3f4f6); padding: 32px; text-align: center; border-top: 1px solid #e5e7eb;'>
                <div style='color: #111827; font-weight: 700; font-size: 20px; margin-bottom: 8px;'>ProdAxSys</div>
                <div style='color: #374151; font-weight: 500; font-size: 14px; margin-bottom: 4px;'>Production and Auxiliary Services System</div>
                <div style='color: #6b7280; font-size: 14px; margin-bottom: 12px;'>Camarines Sur Polytechnic Colleges</div>
                <div style='color: #9ca3af; font-size: 12px; line-height: 1.5;'>
                    <p style='margin: 0 0 4px 0;'>This is an automated message from ProdAxSys. Please do not reply to this email.</p>
                    <p style='margin: 0;'>Sent on {$currentTime} (Philippine Time)</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>";
    }

    /**
     * Generate vehicle pass email template
     */
    private function getVehiclePassTemplate(string $applicantName, array $applicationDetails, string $email, string $status): string
    {
        $currentTime = date('F j, Y \a\t g:i A');
        $applicationNumber = $applicationDetails['application_number'] ?? 'N/A';
        $applicationDate = $applicationDetails['application_date'] ?? date('Y-m-d H:i:s');
        $vehicleType = htmlspecialchars($applicationDetails['vehicle_type'] ?? 'N/A');
        $plateNumber = htmlspecialchars($applicationDetails['plate_number'] ?? 'N/A');
        $rejectionReason = htmlspecialchars($applicationDetails['rejection_reason'] ?? '');
        
        $config = [
            'approved' => [
                'title' => 'Vehicle Pass Approved',
                'subject' => 'Your vehicle pass has been approved',
                'message' => 'Congratulations! Your vehicle pass application has been approved. You can now use your vehicle on campus premises according to the guidelines.',
                'status' => 'APPROVED',
                'gradient' => 'from-green-600 to-emerald-600',
                'status_color' => '#059669',
                'border_color' => '#d1fae5'
            ],
            'rejected' => [
                'title' => 'Vehicle Pass Application Update',
                'subject' => 'Your vehicle pass application needs attention',
                'message' => 'We regret to inform you that your vehicle pass application could not be approved at this time. Please review the details below and consider reapplying.',
                'status' => 'NEEDS ATTENTION',
                'gradient' => 'from-red-600 to-rose-600',
                'status_color' => '#dc2626',
                'border_color' => '#fecaca'
            ],
            'under_review' => [
                'title' => 'Vehicle Pass Under Review',
                'subject' => 'Your vehicle pass application is being reviewed',
                'message' => 'Thank you for your patience. Your vehicle pass application is currently under review by our team. We will notify you once a decision has been made.',
                'status' => 'UNDER REVIEW',
                'gradient' => 'from-blue-600 to-indigo-600',
                'status_color' => '#2563eb',
                'border_color' => '#dbeafe'
            ]
        ];
        
        $ctx = $config[$status] ?? $config['under_review'];
        
        // Generate rejection reason section if applicable
        $rejectionSection = '';
        if ($status === 'rejected' && !empty($rejectionReason)) {
            $rejectionSection = "<div style='background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 24px; margin-bottom: 32px;'>
                <h3 style='margin: 0 0 8px 0; font-size: 14px; font-weight: 600; color: #991b1b;'>Reason for Rejection</h3>
                <p style='margin: 0; font-size: 14px; color: #dc2626; line-height: 1.5;'>{$rejectionReason}</p>
            </div>";
        }
        
        return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>{$ctx['title']} - ProdAxSys</title>
</head>
<body style='margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, \"Helvetica Neue\", Arial, sans-serif; background-color: #f3f4f6;'>
    <div style='min-height: 100vh; padding: 2rem 1rem;'>
        <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden;'>
            
            <!-- Header -->
            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 48px 32px; text-align: center; position: relative;'>
                <div style='position: absolute; inset: 0; background-color: rgba(0, 0, 0, 0.1);'></div>
                <div style='position: relative; z-index: 10;'>
                    <h1 style='margin: 0; color: #ffffff; font-size: 32px; font-weight: 700; letter-spacing: -0.5px;'>ProdAxSys</h1>
                    <p style='margin: 8px 0 0 0; color: rgba(255, 255, 255, 0.9); font-size: 18px; font-weight: 500;'>{$ctx['subject']}</p>
                    <div style='margin-top: 8px; color: rgba(255, 255, 255, 0.8); font-size: 14px;'>CSPC Vehicle Pass System</div>
                </div>
            </div>
            
            <!-- Content -->
            <div style='padding: 48px 32px;'>
                <h2 style='margin: 0 0 16px 0; text-align: center; font-size: 24px; font-weight: 600; color: #111827;'>Hello {$applicantName},</h2>
                <p style='margin: 0 0 32px 0; text-align: center; font-size: 16px; color: #6b7280; line-height: 1.6; max-width: 480px; margin-left: auto; margin-right: auto;'>{$ctx['message']}</p>
                
                <!-- Application Status Box -->
                <div style='background: linear-gradient(135deg, #f9fafb 0%, #ffffff 100%); border: 2px dashed {$ctx['border_color']}; border-radius: 16px; padding: 32px; text-align: center; margin-bottom: 32px; position: relative;'>
                    <div style='position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background-color: #ffffff; padding: 4px 16px; border-radius: 9999px; font-size: 14px; font-weight: 500; color: #6b7280; border: 1px solid #e5e7eb;'>
                        Application Status
                    </div>
                    <div style='background-color: #ffffff; border-radius: 12px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #f3f4f6; margin-top: 16px;'>
                        <div style='font-size: 28px; font-weight: 700; color: {$ctx['status_color']}; margin-bottom: 8px;'>{$ctx['status']}</div>
                        <div style='font-size: 14px; color: #9ca3af;'>
                            <p style='margin: 4px 0;'><strong>Application #:</strong> {$applicationNumber}</p>
                            <p style='margin: 4px 0;'><strong>Application Date:</strong> " . date('M d, Y g:i A', strtotime($applicationDate)) . "</p>
                        </div>
                    </div>
                </div>
                
                <!-- Vehicle Details -->
                <div style='background-color: #eff6ff; border: 1px solid #dbeafe; border-radius: 12px; padding: 24px; margin-bottom: 32px;'>
                    <h3 style='margin: 0 0 16px 0; font-size: 16px; font-weight: 600; color: #1e40af;'>Vehicle Information</h3>
                    <div style='display: grid; grid-template-columns: 1fr 1fr; gap: 16px;'>
                        <div style='background-color: #ffffff; border-radius: 8px; padding: 16px; border: 1px solid #bfdbfe;'>
                            <div style='font-size: 12px; color: #2563eb; font-weight: 500; margin-bottom: 4px;'>Vehicle Type</div>
                            <div style='font-size: 16px; font-weight: 600; color: #1e3a8a;'>{$vehicleType}</div>
                        </div>
                        <div style='background-color: #ffffff; border-radius: 8px; padding: 16px; border: 1px solid #bfdbfe;'>
                            <div style='font-size: 12px; color: #2563eb; font-weight: 500; margin-bottom: 4px;'>Plate Number</div>
                            <div style='font-size: 16px; font-weight: 600; color: #1e3a8a;'>{$plateNumber}</div>
                        </div>
                    </div>
                </div>
                
                {$rejectionSection}
                
                <!-- Support Information -->
                <div style='background-color: #ecfdf5; border: 1px solid #d1fae5; border-radius: 12px; padding: 20px;'>
                    <p style='margin: 0 0 4px 0; font-size: 14px; font-weight: 600; color: #065f46;'>Need assistance?</p>
                    <p style='margin: 0; font-size: 14px; color: #047857;'>Contact support at <a href='mailto:productionandauxilaryservices@gmail.com' style='color: #059669; text-decoration: underline; font-weight: 500;'>productionandauxilaryservices@gmail.com</a></p>
                </div>
            </div>
            
            <!-- Footer -->
            <div style='background: linear-gradient(to right, #f9fafb, #f3f4f6); padding: 32px; text-align: center; border-top: 1px solid #e5e7eb;'>
                <div style='color: #111827; font-weight: 700; font-size: 20px; margin-bottom: 8px;'>ProdAxSys</div>
                <div style='color: #374151; font-weight: 500; font-size: 14px; margin-bottom: 4px;'>Production and Auxiliary Services System</div>
                <div style='color: #6b7280; font-size: 14px; margin-bottom: 12px;'>Camarines Sur Polytechnic Colleges</div>
                <div style='color: #9ca3af; font-size: 12px; line-height: 1.5;'>
                    <p style='margin: 0 0 4px 0;'>This is an automated message from ProdAxSys. Please do not reply to this email.</p>
                    <p style='margin: 0;'>Sent on {$currentTime} (Philippine Time)</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>";
    }

    // ================================
    // PLAIN TEXT TEMPLATES
    // ================================

    /**
     * Generate verification plain text template
     */
    private function getVerificationPlainText(string $name, string $code, string $type): string
    {
        $config = [
            'student_login' => [
                'title' => 'Student Login Verification Code',
                'message' => 'Use this code to complete your login to ProdAxSys Student Portal. This code expires in 5 minutes.',
                'expiry' => '5 minutes'
            ],
            'admin_login' => [
                'title' => 'Admin Login Verification Code', 
                'message' => 'Use this code to complete your login to ProdAxSys Admin Panel. This code expires in 5 minutes.',
                'expiry' => '5 minutes'
            ],
            'password_reset' => [
                'title' => 'Password Reset Verification Code',
                'message' => 'Use this code to reset your ProdAxSys password. This code expires in 10 minutes.',
                'expiry' => '10 minutes'
            ]
        ];
        
        $ctx = $config[$type] ?? $config['student_login'];
        
        return "ProdAxSys - {$ctx['title']}

Production and Auxiliary Services System
Camarines Sur Polytechnic Colleges

Hello {$name},

{$ctx['message']}

Your verification code: {$code}
Expires in: {$ctx['expiry']}

SECURITY NOTICE:
This code is for your account security. Never share this code with anyone. If you did not request this, please ignore this email and contact support immediately.

Need assistance?
Contact support at: productionandauxilaryservices@gmail.com

---
ProdAxSys - CSPC Production and Auxiliary Services
This is an automated message. Please do not reply to this email.
Sent on " . date('F j, Y \a\t g:i A') . " (Philippine Time)";
    }

    /**
     * Generate order plain text template
     */
    private function getOrderPlainText(string $customerName, array $orderDetails, string $type): string
    {
        $orderNumber = $orderDetails['order_number'] ?? 'N/A';
        $orderDate = $orderDetails['order_date'] ?? date('Y-m-d H:i:s');
        $totalAmount = $orderDetails['total_amount'] ?? 0;
        $items = $orderDetails['items'] ?? [];
        $pickupLocation = $orderDetails['pickup_location'] ?? 'CSPC Campus Store';
        
        $config = [
            'order_placed' => [
                'title' => 'Order Confirmation',
                'message' => 'Thank you for your order! We have received your order and it is being processed.',
                'status' => 'Order Confirmed'
            ],
            'order_completed' => [
                'title' => 'Order Ready for Pickup',
                'message' => 'Great news! Your order has been completed and is ready for pickup.',
                'status' => 'Ready for Pickup'
            ]
        ];
        
        $ctx = $config[$type] ?? $config['order_placed'];
        
        // Generate items list
        $itemsList = '';
        if (!empty($items)) {
            $itemsList = "\nORDER ITEMS:\n";
            foreach ($items as $item) {
                $itemName = $item['name'] ?? 'Unknown Item';
                $itemQty = $item['quantity'] ?? 1;
                $itemPrice = $item['price'] ?? 0;
                $itemTotal = $itemQty * $itemPrice;
                $itemsList .= "- {$itemName} (Qty: {$itemQty}) - ₱" . number_format($itemTotal, 2) . "\n";
            }
        }
        
        return "ProdAxSys - {$ctx['title']}

Production and Auxiliary Services System
Camarines Sur Polytechnic Colleges

Hello {$customerName},

{$ctx['message']}

ORDER STATUS: {$ctx['status']}
Order Number: {$orderNumber}
Order Date: " . date('M d, Y g:i A', strtotime($orderDate)) . "
Total Amount: ₱" . number_format($totalAmount, 2) . "
{$itemsList}
PICKUP LOCATION:
{$pickupLocation}
Please bring a valid ID when picking up your order.
Store Hours: Monday - Friday, 8:00 AM - 5:00 PM

Need assistance?
Contact support at: productionandauxilaryservices@gmail.com

---
ProdAxSys Campus Store
This is an automated message from ProdAxSys. Please do not reply to this email.
Sent on " . date('F j, Y \a\t g:i A') . " (Philippine Time)";
    }

    /**
     * Generate vehicle pass plain text template
     */
    private function getVehiclePassPlainText(string $applicantName, array $applicationDetails, string $status): string
    {
        $applicationNumber = $applicationDetails['application_number'] ?? 'N/A';
        $applicationDate = $applicationDetails['application_date'] ?? date('Y-m-d H:i:s');
        $vehicleType = $applicationDetails['vehicle_type'] ?? 'N/A';
        $plateNumber = $applicationDetails['plate_number'] ?? 'N/A';
        $rejectionReason = $applicationDetails['rejection_reason'] ?? '';
        
        $statusMessages = [
            'approved' => 'Congratulations! Your vehicle pass application has been approved.',
            'rejected' => 'We regret to inform you that your vehicle pass application could not be approved at this time.',
            'under_review' => 'Your vehicle pass application is currently under review by our team.'
        ];
        
        $message = $statusMessages[$status] ?? $statusMessages['under_review'];
        
        $rejectionText = '';
        if ($status === 'rejected' && !empty($rejectionReason)) {
            $rejectionText = "\nREASON FOR REJECTION:\n{$rejectionReason}\n";
        }
        
        return "ProdAxSys Vehicle Pass System

Production and Auxiliary Services System
Camarines Sur Polytechnic Colleges

Hello {$applicantName},

{$message}

APPLICATION STATUS: " . strtoupper($status) . "
Application Number: {$applicationNumber}
Application Date: " . date('M d, Y g:i A', strtotime($applicationDate)) . "

VEHICLE INFORMATION:
Vehicle Type: {$vehicleType}
Plate Number: {$plateNumber}
{$rejectionText}
Need assistance?
Contact support at: productionandauxilaryservices@gmail.com

---
ProdAxSys Vehicle Pass System
This is an automated message from ProdAxSys. Please do not reply to this email.
Sent on " . date('F j, Y \a\t g:i A') . " (Philippine Time)";
    }

    // ================================
    // BACKWARD COMPATIBILITY METHODS
    // ================================

    /**
     * Legacy method - use sendAdminVerificationCode() instead
     * @deprecated Use sendAdminVerificationCode() or sendStudentVerificationCode()
     */
    public function sendVerificationCode(string $toEmail, string $name, string $verificationCode): bool
    {
        return $this->sendAdminVerificationCode($toEmail, $name, $verificationCode);
    }

    /**
     * Legacy method - use sendPasswordResetCode() instead
     * @deprecated Use sendPasswordResetCode()
     */
    public function sendStudentPasswordResetCode(string $toEmail, string $name, string $resetCode): bool
    {
        return $this->sendPasswordResetCode($toEmail, $name, $resetCode);
    }

    /**
     * Legacy method - use sendOrderPlacedEmail() instead
     * @deprecated Use sendOrderPlacedEmail()
     */
    public function sendOrderConfirmationEmail(string $toEmail, string $customerName, array $orderDetails): bool
    {
        return $this->sendOrderPlacedEmail($toEmail, $customerName, $orderDetails);
    }

    /**
     * Legacy method - use sendOrderCompletedEmail() instead
     * @deprecated Use sendOrderCompletedEmail()
     */
    public function sendOrderCompletionEmail(string $toEmail, string $customerName, array $orderDetails): bool
    {
        return $this->sendOrderCompletedEmail($toEmail, $customerName, $orderDetails);
    }

    /**
     * Legacy method - use specific vehicle pass methods instead
     * @deprecated Use sendVehiclePassApprovedEmail(), sendVehiclePassRejectedEmail(), or sendVehiclePassUnderReviewEmail()
     */
    public function sendVehiclePassUpdateEmail(string $toEmail, string $applicantName, array $applicationDetails): bool
    {
        $status = strtolower($applicationDetails['status'] ?? 'under_review');
        
        switch ($status) {
            case 'approved':
                return $this->sendVehiclePassApprovedEmail($toEmail, $applicantName, $applicationDetails);
            case 'rejected':
                return $this->sendVehiclePassRejectedEmail($toEmail, $applicantName, $applicationDetails);
            case 'under_review':
            default:
                return $this->sendVehiclePassUnderReviewEmail($toEmail, $applicantName, $applicationDetails);
        }
    }

    // ================================
    // UTILITY FUNCTIONS
    // ================================

    /**
     * Test email configuration
     */
    public function testEmailConfiguration(): array
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->isSMTP();
            $this->phpMailer->Host = $this->config->SMTPHost;
            $this->phpMailer->SMTPAuth = true;
            $this->phpMailer->Username = $this->config->SMTPUser;
            $this->phpMailer->Password = $this->config->SMTPPass;
            $this->phpMailer->SMTPSecure = $this->config->SMTPCrypto === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            $this->phpMailer->Port = $this->config->SMTPPort;
            
            $this->phpMailer->SMTPDebug = SMTP::DEBUG_CONNECTION;
            
            if ($this->phpMailer->smtpConnect()) {
                $this->phpMailer->smtpClose();
                
                return [
                    'success' => true,
                    'message' => 'SMTP configuration is working correctly',
                    'details' => [
                        'host' => $this->config->SMTPHost,
                        'port' => $this->config->SMTPPort,
                        'username' => $this->config->SMTPUser,
                        'encryption' => $this->config->SMTPCrypto,
                        'status' => 'Connected successfully'
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to connect to SMTP server',
                    'details' => [
                        'host' => $this->config->SMTPHost,
                        'port' => $this->config->SMTPPort,
                        'username' => $this->config->SMTPUser,
                        'encryption' => $this->config->SMTPCrypto,
                        'error' => $this->phpMailer->ErrorInfo
                    ]
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'SMTP configuration test failed',
                'details' => [
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ];
        } finally {
            $this->phpMailer->SMTPDebug = 0;
        }
    }
}
