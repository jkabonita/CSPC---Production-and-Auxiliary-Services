<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
use Config\Email as EmailConfig;

/**
 * Vehicle Pass Email Service
 * Handles all email communications for Vehicle Pass updates
 * 
 * Email Triggers:
 * 1. Vehicle Pass Approved - GSU approves application, student receives approval email
 * 2. Vehicle Pass Rejected - GSU rejects application, student receives rejection notice
 * 3. Vehicle Pass Under Review - GSU marks application under review, student gets notification
 * 
 * This service works alongside ComprehensiveNotificationService:
 * - ComprehensiveNotificationService: Creates in-app notifications
 * - VehiclePassEmailService: Sends email notifications
 * 
 * Integration: Call this service from GSUAdmin/VehiclePassController after status updates
 */
class VehiclePassEmailService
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
            // Server settings
            $this->phpMailer->isSMTP();
            $this->phpMailer->Host = $this->config->SMTPHost;
            $this->phpMailer->SMTPAuth = true;
            $this->phpMailer->Username = $this->config->SMTPUser;
            $this->phpMailer->Password = $this->config->SMTPPass;
            $this->phpMailer->SMTPSecure = $this->config->SMTPCrypto === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            $this->phpMailer->Port = $this->config->SMTPPort;
            $this->phpMailer->Timeout = 15; // 15 seconds timeout for easy configuration
            
            // Content settings
            $this->phpMailer->isHTML(true);
            $this->phpMailer->CharSet = 'UTF-8';
            
            // Anti-spam headers
            $this->phpMailer->addCustomHeader('X-Mailer', 'ProdAxSys-VehiclePass-v1.0');
            $this->phpMailer->addCustomHeader('X-Priority', '2'); // High priority for vehicle pass notifications
            $this->phpMailer->addCustomHeader('X-MSMail-Priority', 'High');
            
        } catch (Exception $e) {
            log_message('error', '[VEHICLE-PASS-EMAIL] PHPMailer initialization error: ' . $e->getMessage());
        }
    }

    // ================================
    // PUBLIC EMAIL METHODS
    // ================================

    /**
     * Send vehicle pass approved email
     * Triggered when GSU admin approves a vehicle pass application
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $applicationData Vehicle pass application information
     * @return bool Success status
     */
    public function sendVehiclePassApprovedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC GSU Office');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Vehicle Pass Approved - {$appNumber} - CSPC GSU";
            
            // Embed QR code image if available
            $hasQrCode = false;
            if (!empty($applicationData['qr_code'])) {
                // QR code path is stored as 'uploads/qr_codes/filename.png'
                $qrPath = WRITEPATH . $applicationData['qr_code'];
                log_message('info', "[VEHICLE-PASS-EMAIL] Checking QR code path: {$qrPath}");
                
                if (file_exists($qrPath)) {
                    $this->phpMailer->addEmbeddedImage($qrPath, 'vehicle_pass_qr', 'vehicle_pass_qr.png');
                    $hasQrCode = true;
                    log_message('info', "[VEHICLE-PASS-EMAIL] QR code embedded successfully from: {$qrPath}");
                } else {
                    log_message('warning', "[VEHICLE-PASS-EMAIL] QR code file not found at: {$qrPath}");
                }
            } else {
                log_message('info', "[VEHICLE-PASS-EMAIL] No QR code path in application data");
            }
            
            $this->phpMailer->Body = $this->getApprovedTemplate($studentName, $applicationData, $hasQrCode);
            $this->phpMailer->AltBody = $this->getApprovedPlainText($studentName, $applicationData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Approved email sent to: {$toEmail} for application {$appNumber}" . ($hasQrCode ? ' (with QR code)' : ' (without QR code)'));
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send approved email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending approved email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send vehicle pass rejected email
     * Triggered when GSU admin rejects a vehicle pass application
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $applicationData Vehicle pass application information with rejection reason
     * @return bool Success status
     */
    public function sendVehiclePassRejectedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC GSU Office');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Vehicle Pass Requires Attention - {$appNumber} - CSPC GSU";
            $this->phpMailer->Body = $this->getRejectedTemplate($studentName, $applicationData);
            $this->phpMailer->AltBody = $this->getRejectedPlainText($studentName, $applicationData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Rejected email sent to: {$toEmail} for application {$appNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send rejected email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending rejected email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send vehicle pass under review email
     * Triggered when GSU admin marks application as under review
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $applicationData Vehicle pass application information
     * @return bool Success status
     */
    public function sendVehiclePassUnderReviewEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC GSU Office');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Vehicle Pass Under Review - {$appNumber} - CSPC GSU";
            $this->phpMailer->Body = $this->getUnderReviewTemplate($studentName, $applicationData);
            $this->phpMailer->AltBody = $this->getUnderReviewPlainText($studentName, $applicationData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Under review email sent to: {$toEmail} for application {$appNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send under review email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending under review email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send sticker assigned email
     * Triggered when Admin assigns a sticker number to an approved vehicle pass
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $applicationData Vehicle pass application information with sticker
     * @return bool Success status
     */
    public function sendStickerAssignedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $stickerNumber = $applicationData['sticker_number'] ?? 'N/A';
            $this->phpMailer->Subject = "Sticker Assigned #{$stickerNumber} - {$appNumber} - CSPC";
            $this->phpMailer->Body = $this->getStickerAssignedTemplate($studentName, $applicationData);
            $this->phpMailer->AltBody = $this->getStickerAssignedPlainText($studentName, $applicationData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Sticker assigned email sent to: {$toEmail} for application {$appNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send sticker assigned email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending sticker assigned email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send vehicle pass fully approved email
     * Triggered when GSU admin verifies sticker placement proof and fully approves the application
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $applicationData Vehicle pass application information
     * @return bool Success status
     */
    public function sendVehiclePassFullyApprovedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC GSU Office');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $stickerNumber = $applicationData['sticker_number'] ?? 'N/A';
            $this->phpMailer->Subject = "Vehicle Pass Fully Approved - {$appNumber} - CSPC GSU";
            $this->phpMailer->Body = $this->getFullyApprovedTemplate($studentName, $applicationData);
            $this->phpMailer->AltBody = $this->getFullyApprovedPlainText($studentName, $applicationData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Fully approved email sent to: {$toEmail} for application {$appNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send fully approved email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending fully approved email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send vehicle pass resubmission required email
     * Triggered when GSU admin rejects/marks under review with resubmission requirement
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $applicationData Vehicle pass application information with resubmission details
     * @return bool Success status
     */
    public function sendVehiclePassResubmissionEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC GSU Office');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $isUpdatedRequest = !empty($applicationData['is_updated_request']);
            
            // Set subject line based on whether this is an update
            $subjectPrefix = $isUpdatedRequest ? "Resubmission Request UPDATED" : "Document Resubmission Required";
            $this->phpMailer->Subject = "{$subjectPrefix} - {$appNumber} - CSPC GSU";
            $this->phpMailer->Body = $this->getResubmissionTemplate($studentName, $applicationData);
            $this->phpMailer->AltBody = $this->getResubmissionPlainText($studentName, $applicationData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Resubmission email sent to: {$toEmail} for application {$appNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send resubmission email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending resubmission email: " . $e->getMessage());
            return false;
        }
    }

    // ================================
    // HTML EMAIL TEMPLATES
    // ================================

    /**
     * HTML template for approved vehicle pass email
     * @param string $studentName Student name
     * @param array $applicationData Application data
     * @param bool $hasQrCode Whether QR code is embedded
     */
    private function getApprovedTemplate(string $studentName, array $applicationData, bool $hasQrCode = false): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $approvedAt = isset($applicationData['approved_at']) ? date('F j, Y \a\t g:i A', strtotime($applicationData['approved_at'])) : date('F j, Y \a\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        
        // Calculate validity dates: Valid from approval date, valid for 2 years
        $approvalDate = isset($applicationData['approved_at']) ? strtotime($applicationData['approved_at']) : time();
        $validFrom = isset($applicationData['valid_from']) ? date('F j, Y', strtotime($applicationData['valid_from'])) : date('F j, Y', $approvalDate);
        $validUntil = isset($applicationData['valid_until']) 
            ? date('F j, Y', strtotime($applicationData['valid_until'])) 
            : (isset($applicationData['sticker_valid_until']) 
                ? date('F j, Y', strtotime($applicationData['sticker_valid_until'])) 
                : date('F j, Y', strtotime('+2 years', $approvalDate)));
        
        // Calculate QR code expiry (7 days from approval)
        $qrExpiryDate = date('F j, Y', strtotime('+7 days', $approvalDate));
        
        $price = isset($applicationData['price']) ? number_format($applicationData['price'], 2) : '0.00';
        $remarks = htmlspecialchars($applicationData['remarks'] ?? '');
        
        // Build QR code section HTML if QR code is available
        $qrCodeSection = '';
        if ($hasQrCode) {
            $qrCodeSection = <<<QRHTML
                            
                            <!-- QR Code Section -->
                            <div style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 2px solid #10b981; border-radius: 12px; padding: 30px; margin: 25px 0; text-align: center;">
                                <h2 style="margin: 0 0 20px; color: #065f46; font-size: 20px; font-weight: bold;">🎫 Your Vehicle Pass QR Code</h2>
                                <div style="background: #ffffff; border-radius: 8px; padding: 20px; display: inline-block; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                                    <img src="cid:vehicle_pass_qr" alt="Vehicle Pass QR Code" style="max-width: 200px; height: auto; border: 1px solid #d1d5db; border-radius: 4px;">
                                </div>
                                <p style="margin: 20px 0 5px; color: #065f46; font-size: 14px; font-weight: bold;">Application: {$appNumber}</p>
                                <p style="margin: 0; color: #047857; font-size: 16px; font-weight: bold; line-height: 1.6;">
                                    Present this QR code at the Production and Auxiliary Services<br>to assign your Sticker Number.
                                </p>
                                <p style="margin: 15px 0 0; padding: 10px 20px; background: #fef3c7; border-radius: 6px; display: inline-block; color: #92400e; font-size: 13px;">
                                    ⏰ QR Code expires on: <strong>{$qrExpiryDate}</strong>
                                </p>
                            </div>
QRHTML;
        }
        
        // Build remarks section if remarks exist
        $remarksSection = '';
        if (!empty($remarks) && $remarks !== 'Approved by GSU Admin') {
            $remarksSection = <<<REMARKSHTML
                            
                            <!-- Remarks Section -->
                            <div style="background: #eff6ff; border-left: 4px solid #6366f1; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #4338ca; font-size: 16px; font-weight: bold;">📝 Remarks from GSU Office:</h3>
                                <p style="margin: 0; color: #3730a3; font-size: 14px; line-height: 1.6;">{$remarks}</p>
                            </div>
REMARKSHTML;
        }
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Pass Approved</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">Vehicle Pass Approved!</h1>
                            <p style="margin: 10px 0 0; color: #d1fae5; font-size: 16px;">Congratulations! Your application has been approved</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Great news! Your vehicle pass application <strong>{$appNumber}</strong> has been approved by the GSU Office. You can now proceed with the payment to complete your application.
                            </p>
{$qrCodeSection}
{$remarksSection}
                            <!-- Application Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #10b981; font-size: 18px; font-weight: bold;">Application Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Approved At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$approvedAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Valid From:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$validFrom}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Valid Until:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$validUntil}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Payment Required:</td>
                                        <td style="color: #111827; font-size: 16px; font-weight: bold; text-align: right; padding: 8px 0;">₱{$price}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">Next Steps:</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Log in to your ProdAxSys account</li>
                                    <li>Go to "Vehicle Pass" section</li>
                                    <li>View your QR code and payment details</li>
                                    <li>Proceed to GSU Office for payment (₱{$price})</li>
                                    <li>Present your QR code for verification</li>
                                    <li>Receive your vehicle pass sticker after payment</li>
                                </ul>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>Important:</strong> Your QR code has been generated. Please complete the payment within 7 days to avoid expiration.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                If you have any questions, please visit the GSU Office during office hours.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * HTML template for resubmission required vehicle pass email
     */
    private function getResubmissionTemplate(string $studentName, array $applicationData): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $reviewedAt = isset($applicationData['reviewed_at']) ? date('F j, Y \\a\\t g:i A', strtotime($applicationData['reviewed_at'])) : date('F j, Y \\a\\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        $remarks = htmlspecialchars($applicationData['remarks'] ?? 'Please resubmit required documents');
        $reuploadReason = htmlspecialchars($applicationData['reupload_reason'] ?? $remarks);
        
        // Check if this is an updated resubmission request
        $isUpdatedRequest = !empty($applicationData['is_updated_request']);
        
        // Set title and description based on whether this is an update
        $emailTitle = $isUpdatedRequest ? "Resubmission Request Updated" : "Document Resubmission Required";
        $emailSubtitle = $isUpdatedRequest ? "The document requirements have been updated" : "Action required for your application";
        $headerText = $isUpdatedRequest ? "The GSU Office has updated the document resubmission requirements for your application. Please review the changes below." : "Your vehicle pass application <strong>{$appNumber}</strong> requires document resubmission. Please review the details and take action as soon as possible.";
        
        // Parse required documents
        $requiredDocuments = '';
        if (!empty($applicationData['reupload_required_documents'])) {
            $docs = json_decode($applicationData['reupload_required_documents'], true) ?? [];
            if (!empty($docs)) {
                foreach ($docs as $doc) {
                    $docLabel = $this->getDocumentLabel($doc);
                    $requiredDocuments .= "<li style='color: #dc2626; font-size: 14px; padding: 4px 0;'>{$docLabel}</li>";
                }
            } else {
                $requiredDocuments = "<li style='color: #dc2626; font-size: 14px; padding: 4px 0;'>All submitted documents</li>";
            }
        } else {
            $requiredDocuments = "<li style='color: #dc2626; font-size: 14px; padding: 4px 0;'>All submitted documents</li>";
        }
        
        // Update notification banner (only shown for updated requests)
        $updateBanner = '';
        if ($isUpdatedRequest) {
            $updateBanner = <<<BANNER
                            <!-- Update Notification -->
                            <div style="background: #eff6ff; border: 2px solid #3b82f6; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <div style="display: flex; align-items: center;">
                                    <div style="color: #1e40af; font-size: 24px; margin-right: 15px;">ℹ️</div>
                                    <div>
                                        <h3 style="margin: 0 0 5px; color: #1e3a8a; font-size: 16px; font-weight: bold;">Updated Request</h3>
                                        <p style="margin: 0; color: #1e40af; font-size: 14px; line-height: 1.6;">
                                            The GSU Office has modified the document requirements. The list below reflects the <strong>current documents needed</strong>. Previous requirements have been updated.
                                        </p>
                                    </div>
                                </div>
                            </div>
BANNER;
        }
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$emailTitle}</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">{$emailTitle}</h1>
                            <p style="margin: 10px 0 0; color: #fee2e2; font-size: 16px;">{$emailSubtitle}</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                {$headerText}
                            </p>
                            
{$updateBanner}
                            
                            <!-- Application Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #dc2626; font-size: 18px; font-weight: bold;">Application Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Reviewed At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$reviewedAt}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Resubmission Reason -->
                            <div style="background: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #991b1b; font-size: 16px; font-weight: bold;">Reason for Resubmission:</h3>
                                <p style="margin: 0; color: #7f1d1d; font-size: 14px; line-height: 1.6;">{$reuploadReason}</p>
                            </div>
                            
                            <!-- Required Documents -->
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #92400e; font-size: 16px; font-weight: bold;">Documents to Resubmit:</h3>
                                <ul style="margin: 0; padding-left: 20px; line-height: 1.8;">
                                    {$requiredDocuments}
                                </ul>
                            </div>
                            
                            <!-- Action Steps -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">How to Resubmit:</h3>
                                <ol style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Log in to your ProdAxSys account</li>
                                    <li>Go to "Vehicle Pass" section</li>
                                    <li>Find application <strong>{$appNumber}</strong></li>
                                    <li>Click "Resubmit Documents" button</li>
                                    <li>Upload the required documents listed above</li>
                                    <li>Submit your resubmission</li>
                                </ol>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>Important:</strong> Please resubmit the required documents as soon as possible to avoid delays in processing your application.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                If you have questions about the required documents, please visit the GSU Office during office hours or contact us for assistance.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * HTML template for rejected vehicle pass email
     */
    private function getRejectedTemplate(string $studentName, array $applicationData): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $reviewedAt = isset($applicationData['reviewed_at']) ? date('F j, Y \a\t g:i A', strtotime($applicationData['reviewed_at'])) : date('F j, Y \a\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        $remarks = htmlspecialchars($applicationData['remarks'] ?? 'Requirements not met');
        $requiresResubmission = !empty($applicationData['requires_resubmission']);
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Pass Requires Attention</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">Application Requires Attention</h1>
                            <p style="margin: 10px 0 0; color: #fef3c7; font-size: 16px;">Your vehicle pass application needs review</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Your vehicle pass application <strong>{$appNumber}</strong> requires your attention. Please review the details below.
                            </p>
                            
                            <!-- Application Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #f59e0b; font-size: 18px; font-weight: bold;">Application Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Reviewed At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$reviewedAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0; vertical-align: top;">Reason:</td>
                                        <td style="color: #dc2626; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$remarks}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Action Required -->
                            <div style="background: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #991b1b; font-size: 16px; font-weight: bold;">Action Required:</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #991b1b; font-size: 14px; line-height: 1.8;">
                                    <li>Review the rejection reason carefully</li>
                                    <li>Prepare the necessary documents/corrections</li>
                                    {$requiresResubmissionLi}
                                    <li>Contact the GSU Office if you need clarification</li>
                                </ul>
                            </div>
                            
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #1e40af; font-size: 14px; line-height: 1.6;">
                                    <strong>How to proceed:</strong><br>
                                    1. Log in to your ProdAxSys account<br>
                                    2. Go to "Vehicle Pass" section<br>
                                    3. View your application details<br>
                                    4. Follow the instructions provided
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                If you have questions about this decision, please visit the GSU Office during office hours.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * HTML template for under review vehicle pass email
     */
    private function getUnderReviewTemplate(string $studentName, array $applicationData): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $reviewedAt = isset($applicationData['reviewed_at']) ? date('F j, Y \a\t g:i A', strtotime($applicationData['reviewed_at'])) : date('F j, Y \a\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Pass Under Review</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">Application Under Review</h1>
                            <p style="margin: 10px 0 0; color: #dbeafe; font-size: 16px;">Your application is being processed</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Your vehicle pass application <strong>{$appNumber}</strong> is now under review by the GSU Office.
                            </p>
                            
                            <!-- Application Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #3b82f6; font-size: 18px; font-weight: bold;">Application Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Status Updated:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$reviewedAt}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- What to Expect -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">What to Expect:</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>GSU Office is reviewing your submitted documents</li>
                                    <li>The review process typically takes 1-3 business days</li>
                                    <li>You will be notified once a decision has been made</li>
                                    <li>No action is required from you at this time</li>
                                </ul>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                Thank you for your patience. We'll notify you as soon as your application has been processed.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * HTML template for sticker assigned email
     */
    private function getStickerAssignedTemplate(string $studentName, array $applicationData): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $stickerNumber = htmlspecialchars($applicationData['sticker_number'] ?? 'N/A');
        $assignedAt = isset($applicationData['sticker_assigned_at']) ? date('F j, Y \\a\\t g:i A', strtotime($applicationData['sticker_assigned_at'])) : date('F j, Y \\a\\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        $price = isset($applicationData['price']) ? number_format($applicationData['price'], 2) : '0.00';
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sticker Assigned</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">🎫 Sticker Assigned!</h1>
                            <p style="margin: 10px 0 0; color: #d1fae5; font-size: 16px;">Your vehicle pass sticker is ready</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Great news! Your vehicle pass sticker number has been assigned. Please upload sticker placement proof to complete the verification process.
                            </p>
                            
                            <!-- Sticker Details Box -->
                            <div style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 2px solid #10b981; border-radius: 8px; padding: 25px; margin: 20px 0; text-align: center;">
                                <div style="background: #ffffff; border-radius: 6px; padding: 20px; display: inline-block; min-width: 250px;">
                                    <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Your Sticker Number</p>
                                    <h2 style="margin: 0; color: #10b981; font-size: 36px; font-weight: bold; letter-spacing: 2px;">#{$stickerNumber}</h2>
                                </div>
                            </div>
                            
                            <!-- Application Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #10b981; font-size: 18px; font-weight: bold;">Application Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Sticker Assigned At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$assignedAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Payment Amount:</td>
                                        <td style="color: #10b981; font-size: 16px; font-weight: bold; text-align: right; padding: 8px 0;">₱{$price}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">📸 Next Steps - Upload Sticker Proof:</h3>
                                <ol style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Place the sticker on your vehicle</li>
                                    <li>Take a clear photo of the sticker placement</li>
                                    <li>Log in to your ProdAxSys account</li>
                                    <li>Go to "Vehicle Pass" section</li>
                                    <li>Click "Upload Sticker Proof" button</li>
                                    <li>Upload your sticker placement photo</li>
                                    <li>Wait for GSU verification (usually 1-2 days)</li>
                                </ol>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>⚠️ Important:</strong> You must upload a clear photo of your sticker placement to complete the verification process. Your application will remain partially approved until the proof is verified by GSU admin.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                If you have any questions, please visit the GSU Office during office hours.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * Plain text template for sticker assigned email
     */
    private function getStickerAssignedPlainText(string $studentName, array $applicationData): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $stickerNumber = $applicationData['sticker_number'] ?? 'N/A';
        $assignedAt = isset($applicationData['sticker_assigned_at']) ? date('F j, Y \\a\\t g:i A', strtotime($applicationData['sticker_assigned_at'])) : date('F j, Y \\a\\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        $price = isset($applicationData['price']) ? number_format($applicationData['price'], 2) : '0.00';
        
        return <<<TEXT
STICKER ASSIGNED - UPLOAD PROOF REQUIRED

Dear {$studentName},

Great news! Your vehicle pass sticker number has been assigned. Please upload sticker placement proof to complete the verification process.

YOUR STICKER NUMBER: #{$stickerNumber}

APPLICATION DETAILS:
Application Number: {$appNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}
Sticker Assigned At: {$assignedAt}
Payment Amount: ₱{$price}

NEXT STEPS - UPLOAD STICKER PROOF:
1. Place the sticker on your vehicle
2. Take a clear photo of the sticker placement
3. Log in to your ProdAxSys account
4. Go to "Vehicle Pass" section
5. Click "Upload Sticker Proof" button
6. Upload your sticker placement photo
7. Wait for GSU verification (usually 1-2 days)

IMPORTANT: You must upload a clear photo of your sticker placement to complete the verification process. Your application will remain partially approved until the proof is verified by GSU admin.

If you have any questions, please visit the GSU Office during office hours.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    // ================================
    // PLAIN TEXT EMAIL TEMPLATES
    // ================================

    /**
     * Plain text template for approved vehicle pass email
     */
    private function getApprovedPlainText(string $studentName, array $applicationData): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $approvedAt = isset($applicationData['approved_at']) ? date('F j, Y \a\t g:i A', strtotime($applicationData['approved_at'])) : date('F j, Y \a\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        
        // Calculate validity dates: Valid from approval date, valid for 2 years
        $approvalDate = isset($applicationData['approved_at']) ? strtotime($applicationData['approved_at']) : time();
        $validFrom = isset($applicationData['valid_from']) ? date('F j, Y', strtotime($applicationData['valid_from'])) : date('F j, Y', $approvalDate);
        $validUntil = isset($applicationData['valid_until']) 
            ? date('F j, Y', strtotime($applicationData['valid_until'])) 
            : (isset($applicationData['sticker_valid_until']) 
                ? date('F j, Y', strtotime($applicationData['sticker_valid_until'])) 
                : date('F j, Y', strtotime('+2 years', $approvalDate)));
        
        $price = isset($applicationData['price']) ? number_format($applicationData['price'], 2) : '0.00';
        
        return <<<TEXT
VEHICLE PASS APPROVED

Dear {$studentName},

Great news! Your vehicle pass application {$appNumber} has been approved by the GSU Office.

APPLICATION DETAILS:
Application Number: {$appNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}
Approved At: {$approvedAt}
Valid From: {$validFrom}
Valid Until: {$validUntil}
Payment Required: ₱{$price}

NEXT STEPS:
1. Log in to your ProdAxSys account
2. Go to "Vehicle Pass" section
3. View your QR code and payment details
4. Proceed to GSU Office for payment (₱{$price})
5. Present your QR code for verification
6. Receive your vehicle pass sticker after payment

IMPORTANT: Your QR code has been generated. Please complete the payment within 7 days to avoid expiration.

If you have any questions, please visit the GSU Office during office hours.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Plain text template for rejected vehicle pass email
     */
    private function getRejectedPlainText(string $studentName, array $applicationData): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $reviewedAt = isset($applicationData['reviewed_at']) ? date('F j, Y \a\t g:i A', strtotime($applicationData['reviewed_at'])) : date('F j, Y \a\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        $remarks = $applicationData['remarks'] ?? 'Requirements not met';
        $requiresResubmission = !empty($applicationData['requires_resubmission']);
        
        return <<<TEXT
VEHICLE PASS APPLICATION REQUIRES ATTENTION

Dear {$studentName},

Your vehicle pass application {$appNumber} requires your attention.

APPLICATION DETAILS:
Application Number: {$appNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}
Reviewed At: {$reviewedAt}
Reason: {$remarks}

ACTION REQUIRED:
- Review the rejection reason carefully
- Prepare the necessary documents/corrections
{$resubmissionText}- Contact the GSU Office if you need clarification

HOW TO PROCEED:
1. Log in to your ProdAxSys account
2. Go to "Vehicle Pass" section
3. View your application details
4. Follow the instructions provided

If you have questions about this decision, please visit the GSU Office during office hours.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Plain text template for under review vehicle pass email
     */
    private function getUnderReviewPlainText(string $studentName, array $applicationData): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $reviewedAt = isset($applicationData['reviewed_at']) ? date('F j, Y \a\t g:i A', strtotime($applicationData['reviewed_at'])) : date('F j, Y \a\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        
        return <<<TEXT
VEHICLE PASS APPLICATION UNDER REVIEW

Dear {$studentName},

Your vehicle pass application {$appNumber} is now under review by the GSU Office.

APPLICATION DETAILS:
Application Number: {$appNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}
Status Updated: {$reviewedAt}

WHAT TO EXPECT:
- GSU Office is reviewing your submitted documents
- The review process typically takes 1-3 business days
- You will be notified once a decision has been made
- No action is required from you at this time

Thank you for your patience. We'll notify you as soon as your application has been processed.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Plain text template for resubmission required vehicle pass email
     */
    private function getResubmissionPlainText(string $studentName, array $applicationData): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $reviewedAt = isset($applicationData['reviewed_at']) ? date('F j, Y \\a\\t g:i A', strtotime($applicationData['reviewed_at'])) : date('F j, Y \\a\\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        $reuploadReason = $applicationData['reupload_reason'] ?? $applicationData['remarks'] ?? 'Please resubmit required documents';
        
        // Parse required documents
        $requiredDocsList = 'All submitted documents';
        if (!empty($applicationData['reupload_required_documents'])) {
            $docs = json_decode($applicationData['reupload_required_documents'], true) ?? [];
            if (!empty($docs)) {
                $docLabels = [];
                foreach ($docs as $doc) {
                    $docLabels[] = $this->getDocumentLabel($doc);
                }
                $requiredDocsList = implode(', ', $docLabels);
            }
        }
        
        return <<<TEXT
DOCUMENT RESUBMISSION REQUIRED

Dear {$studentName},

Your vehicle pass application {$appNumber} requires document resubmission. Please review the details and take action as soon as possible.

APPLICATION DETAILS:
Application Number: {$appNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}
Reviewed At: {$reviewedAt}

REASON FOR RESUBMISSION:
{$reuploadReason}

DOCUMENTS TO RESUBMIT:
{$requiredDocsList}

HOW TO RESUBMIT:
1. Log in to your ProdAxSys account
2. Go to "Vehicle Pass" section
3. Find application {$appNumber}
4. Click "Resubmit Documents" button
5. Upload the required documents listed above
6. Submit your resubmission

IMPORTANT: Please resubmit the required documents as soon as possible to avoid delays in processing your application.

If you have questions about the required documents, please visit the GSU Office during office hours or contact us for assistance.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * HTML template for fully approved vehicle pass email
     */
    private function getFullyApprovedTemplate(string $studentName, array $applicationData): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $stickerNumber = htmlspecialchars($applicationData['sticker_number'] ?? 'N/A');
        $verifiedAt = isset($applicationData['sticker_placement_verified_at']) ? date('F j, Y \\a\\t g:i A', strtotime($applicationData['sticker_placement_verified_at'])) : date('F j, Y \\a\\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Pass Fully Approved</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 32px; font-weight: bold;">🎉 Fully Approved!</h1>
                            <p style="margin: 10px 0 0; color: #d1fae5; font-size: 18px;">Your vehicle pass is now complete</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Congratulations! Your vehicle pass application <strong>{$appNumber}</strong> has been fully approved! Your sticker placement has been verified and your vehicle pass is now active.
                            </p>
                            
                            <!-- Success Badge -->
                            <div style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 3px solid #10b981; border-radius: 12px; padding: 30px; margin: 30px 0; text-align: center;">
                                <div style="font-size: 64px; margin-bottom: 15px;">✅</div>
                                <h2 style="margin: 0 0 10px; color: #065f46; font-size: 24px; font-weight: bold;">Process Complete!</h2>
                                <p style="margin: 0; color: #047857; font-size: 16px;">You can now use your vehicle on campus</p>
                            </div>
                            
                            <!-- Application Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #10b981; font-size: 18px; font-weight: bold;">Vehicle Pass Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Sticker Number:</td>
                                        <td style="color: #10b981; font-size: 16px; font-weight: bold; text-align: right; padding: 8px 0;">#{$stickerNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Verified At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$verifiedAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Status:</td>
                                        <td style="color: #10b981; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">✅ FULLY APPROVED</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Important Reminders -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">📋 Important Reminders:</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Keep your sticker visible on your vehicle at all times</li>
                                    <li>Follow all campus traffic rules and regulations</li>
                                    <li>Your vehicle pass is valid for the duration specified</li>
                                    <li>Report any issues with your sticker to the GSU Office</li>
                                    <li>Renew your vehicle pass before expiration</li>
                                </ul>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>⚠️ Note:</strong> Damage to or tampering with your vehicle pass sticker may result in suspension of parking privileges. Please handle with care.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 16px; line-height: 1.6; text-align: center; font-weight: bold;">
                                Thank you for your cooperation! Drive safely on campus.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * Plain text template for fully approved vehicle pass email
     */
    private function getFullyApprovedPlainText(string $studentName, array $applicationData): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $stickerNumber = $applicationData['sticker_number'] ?? 'N/A';
        $verifiedAt = isset($applicationData['sticker_placement_verified_at']) ? date('F j, Y \\a\\t g:i A', strtotime($applicationData['sticker_placement_verified_at'])) : date('F j, Y \\a\\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        
        return <<<TEXT
VEHICLE PASS FULLY APPROVED!

Dear {$studentName},

Congratulations! Your vehicle pass application {$appNumber} has been fully approved! Your sticker placement has been verified and your vehicle pass is now active.

✅ PROCESS COMPLETE!
You can now use your vehicle on campus

VEHICLE PASS DETAILS:
Application Number: {$appNumber}
Sticker Number: #{$stickerNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}
Verified At: {$verifiedAt}
Status: ✅ FULLY APPROVED

IMPORTANT REMINDERS:
- Keep your sticker visible on your vehicle at all times
- Follow all campus traffic rules and regulations
- Your vehicle pass is valid for the duration specified
- Report any issues with your sticker to the GSU Office
- Renew your vehicle pass before expiration

NOTE: Damage to or tampering with your vehicle pass sticker may result in suspension of parking privileges. Please handle with care.

Thank you for your cooperation! Drive safely on campus.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }
    
    /**
     * Send edit consent request email
     * Triggered when GSU/Admin requests permission to edit sticker number
     */
    public function sendEditConsentRequestEmail(string $toEmail, string $studentName, array $applicationData, string $requesterName, string $requesterType, string $reason = ''): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC GSU Office');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Edit Consent Request - {$appNumber} - CSPC GSU";
            $this->phpMailer->Body = $this->getEditConsentRequestTemplate($studentName, $applicationData, $requesterName, $requesterType, $reason);
            $this->phpMailer->AltBody = $this->getEditConsentRequestPlainText($studentName, $applicationData, $requesterName, $requesterType, $reason);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Edit consent request email sent to: {$toEmail} for application {$appNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send edit consent request email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending edit consent request email: " . $e->getMessage());
            return false;
        }
    }

    private function getEditConsentRequestTemplate(string $studentName, array $applicationData, string $requesterName, string $requesterType, string $reason): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $stickerNumber = htmlspecialchars($applicationData['sticker_number'] ?? 'N/A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        $requesterNameEscaped = htmlspecialchars($requesterName);
        $requesterTypeEscaped = htmlspecialchars($requesterType);
        $reasonEscaped = htmlspecialchars($reason ?: 'No specific reason provided');
        $requestedAt = date('F j, Y @ g:i A');
        
        // Use dynamic_site_url helper for dynamic URL generation
        $actionUrl = function_exists('dynamic_site_url') ? dynamic_site_url('student/vehicle-pass') : base_url('student/vehicle-pass');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Consent Request</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">🔐 Edit Permission Requested</h1>
                            <p style="margin: 10px 0 0; color: #e0e7ff; font-size: 16px;">Your approval is needed</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                <strong>{$requesterNameEscaped}</strong> ({$requesterTypeEscaped}) has requested your consent to edit the sticker number on your vehicle pass application <strong>{$appNumber}</strong>.
                            </p>
                            
                            <!-- Request Details Box -->
                            <div style="background: #eef2ff; border: 2px solid #6366f1; border-radius: 8px; padding: 20px; margin: 25px 0;">
                                <h2 style="margin: 0 0 15px; color: #4338ca; font-size: 18px; font-weight: bold;">📋 Request Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Requested By:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$requesterNameEscaped}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Role:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$requesterTypeEscaped}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Requested At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$requestedAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0; vertical-align: top;">Reason:</td>
                                        <td style="color: #4338ca; font-size: 14px; font-weight: 500; text-align: right; padding: 8px 0;">{$reasonEscaped}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Application Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #6366f1; font-size: 18px; font-weight: bold;">Vehicle Pass Information</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Current Sticker Number:</td>
                                        <td style="color: #6366f1; font-size: 16px; font-weight: bold; text-align: right; padding: 8px 0;">#{$stickerNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Action Required -->
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #92400e; font-size: 16px; font-weight: bold;">⚠️ Action Required:</h3>
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    You need to approve or deny this edit request. Please log in to your account to respond.
                                </p>
                            </div>
                            
                            <!-- How to Respond -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">📱 How to Respond:</h3>
                                <ol style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Log in to your ProdAxSys account</li>
                                    <li>Go to "Vehicle Pass" section</li>
                                    <li>Find application <strong>{$appNumber}</strong></li>
                                    <li>Review the edit consent request</li>
                                    <li>Click "Approve" or "Deny" based on your decision</li>
                                </ol>
                            </div>
                            
                            <!-- Call to Action Button -->
                            <div style="text-align: center; margin: 30px 0;">
                                <a href="{$actionUrl}" style="display: inline-block; background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; box-shadow: 0 4px 6px rgba(99, 102, 241, 0.3);">View & Respond to Request</a>
                            </div>
                            
                            <div style="background: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #991b1b; font-size: 14px; line-height: 1.6;">
                                    <strong>Important:</strong> If you did not expect this request or have concerns, please contact the GSU Office immediately before responding.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                If you have questions about this request, please visit the GSU Office during office hours.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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

    private function getEditConsentRequestPlainText(string $studentName, array $applicationData, string $requesterName, string $requesterType, string $reason): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $stickerNumber = $applicationData['sticker_number'] ?? 'N/A';
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        $reasonText = $reason ?: 'No specific reason provided';
        $requestedAt = date('F j, Y @ g:i A');
        
        // Use dynamic_site_url helper for dynamic URL generation
        $actionUrl = function_exists('dynamic_site_url') ? dynamic_site_url('student/vehicle-pass') : base_url('student/vehicle-pass');
        
        return <<<TEXT
EDIT PERMISSION REQUESTED - ACTION REQUIRED

Dear {$studentName},

{$requesterName} ({$requesterType}) has requested your consent to edit the sticker number on your vehicle pass application {$appNumber}.

REQUEST DETAILS:
Requested By: {$requesterName}
Role: {$requesterType}
Requested At: {$requestedAt}
Reason: {$reasonText}

VEHICLE PASS INFORMATION:
Application Number: {$appNumber}
Current Sticker Number: #{$stickerNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}

ACTION REQUIRED:
You need to approve or deny this edit request. Please log in to your account to respond.

HOW TO RESPOND:
1. Log in to your ProdAxSys account
2. Go to "Vehicle Pass" section
3. Find application {$appNumber}
4. Review the edit consent request
5. Click "Approve" or "Deny" based on your decision

View & Respond: {$actionUrl}

IMPORTANT: If you did not expect this request or have concerns, please contact the GSU Office immediately before responding.

If you have questions about this request, please visit the GSU Office during office hours.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Send sticker number updated email
     * Triggered when Admin/GSU edits sticker number after consent
     * 
     * @param string $toEmail Student email address
     * @param array $emailData Email data with student_name, application_number, old_sticker, new_sticker, view_url
     * @return bool Success status
     */
    public function sendStickerUpdateNotification(string $toEmail, array $emailData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC GSU Office');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $emailData['student_name'] ?? 'Student');
            
            $appNumber = $emailData['application_number'] ?? 'N/A';
            $this->phpMailer->Subject = "Sticker Number Updated - {$appNumber} - CSPC GSU";
            $this->phpMailer->Body = $this->getStickerUpdateTemplate($emailData);
            $this->phpMailer->AltBody = $this->getStickerUpdatePlainText($emailData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Sticker update email sent to: {$toEmail} for application {$appNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send sticker update email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending sticker update email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * HTML template for sticker update email
     */
    private function getStickerUpdateTemplate(array $emailData): string
    {
        $studentName = htmlspecialchars($emailData['student_name'] ?? 'Student');
        $appNumber = htmlspecialchars($emailData['application_number'] ?? 'N/A');
        $oldSticker = htmlspecialchars($emailData['old_sticker'] ?? 'N/A');
        $newSticker = htmlspecialchars($emailData['new_sticker'] ?? 'N/A');
        $viewUrl = $emailData['view_url'] ?? base_url('student/vehicle-pass');
        $updatedAt = date('F j, Y @ g:i A');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sticker Number Updated</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">🔄 Sticker Number Updated!</h1>
                            <p style="margin: 10px 0 0; color: #d1fae5; font-size: 16px;">Your vehicle pass sticker number has been changed</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Your vehicle pass sticker number for application <strong>{$appNumber}</strong> has been updated by the GSU Office.
                            </p>
                            
                            <!-- Sticker Change Box -->
                            <div style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 2px solid #10b981; border-radius: 8px; padding: 25px; margin: 25px 0;">
                                <h2 style="margin: 0 0 20px; color: #065f46; font-size: 20px; font-weight: bold; text-align: center;">Sticker Number Change</h2>
                                
                                <table width="100%" cellpadding="15" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="text-align: center; padding: 15px;">
                                            <div style="background: #ffffff; border-radius: 6px; padding: 20px;">
                                                <p style="margin: 0 0 8px; color: #6b7280; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">Previous Sticker</p>
                                                <h3 style="margin: 0; color: #dc2626; font-size: 28px; font-weight: bold; text-decoration: line-through;">#{$oldSticker}</h3>
                                            </div>
                                        </td>
                                        <td style="text-align: center; padding: 15px; width: 60px;">
                                            <div style="color: #10b981; font-size: 32px; font-weight: bold;">→</div>
                                        </td>
                                        <td style="text-align: center; padding: 15px;">
                                            <div style="background: #ffffff; border-radius: 6px; padding: 20px; box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);">
                                                <p style="margin: 0 0 8px; color: #6b7280; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">New Sticker</p>
                                                <h3 style="margin: 0; color: #10b981; font-size: 28px; font-weight: bold;">#{$newSticker}</h3>
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Application Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #10b981; font-size: 18px; font-weight: bold;">Update Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Updated At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$updatedAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Previous Sticker:</td>
                                        <td style="color: #dc2626; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0; text-decoration: line-through;">#{$oldSticker}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Current Sticker:</td>
                                        <td style="color: #10b981; font-size: 16px; font-weight: bold; text-align: right; padding: 8px 0;">#{$newSticker}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Action Required -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">✅ What This Means:</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Your vehicle pass is still valid and active</li>
                                    <li>The physical sticker number has been changed</li>
                                    <li>No action is required from you</li>
                                    <li>You can view the updated information in your account</li>
                                </ul>
                            </div>
                            
                            <!-- Call to Action Button -->
                            <div style="text-align: center; margin: 30px 0;">
                                <a href="{$viewUrl}" style="display: inline-block; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);">View Vehicle Pass</a>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>ℹ️ Note:</strong> If you have any questions about this change, please contact the GSU Office during office hours.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                Thank you for your cooperation.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * Plain text template for sticker update email
     */
    private function getStickerUpdatePlainText(array $emailData): string
    {
        $studentName = $emailData['student_name'] ?? 'Student';
        $appNumber = $emailData['application_number'] ?? 'N/A';
        $oldSticker = $emailData['old_sticker'] ?? 'N/A';
        $newSticker = $emailData['new_sticker'] ?? 'N/A';
        $viewUrl = $emailData['view_url'] ?? base_url('student/vehicle-pass');
        $updatedAt = date('F j, Y @ g:i A');
        
        return <<<TEXT
STICKER NUMBER UPDATED

Dear {$studentName},

Your vehicle pass sticker number for application {$appNumber} has been updated by the GSU Office.

STICKER NUMBER CHANGE:
Previous Sticker: #{$oldSticker} (OLD)
New Sticker: #{$newSticker} (CURRENT)

UPDATE DETAILS:
Application Number: {$appNumber}
Updated At: {$updatedAt}
Previous Sticker: #{$oldSticker}
Current Sticker: #{$newSticker}

WHAT THIS MEANS:
- Your vehicle pass is still valid and active
- The physical sticker number has been changed
- No action is required from you
- You can view the updated information in your account

View Vehicle Pass: {$viewUrl}

NOTE: If you have any questions about this change, please contact the GSU Office during office hours.

Thank you for your cooperation.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Convert document field names to user-friendly labels
     */
    private function getDocumentLabel(string $fieldName): string
    {
        $labels = [
            'or_document' => 'Official Receipt (OR)',
            'cr_document' => 'Certificate of Registration (CR)',
            'id_document' => 'Valid ID',
            'student_id_scan' => 'Student ID Scan',
            'sticker_placement_proof' => 'Sticker Placement Proof'
        ];
        
        return htmlspecialchars($labels[$fieldName] ?? ucfirst(str_replace('_', ' ', $fieldName)));
    }

    /**
     * Send sticker renewal notification email
     * Triggered when Admin renews a vehicle pass sticker validity
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $applicationData Vehicle pass application information with renewal details
     * @return bool Success status
     */
    public function sendStickerRenewalNotification(string $toEmail, string $studentName, array $applicationData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $stickerNumber = $applicationData['sticker_number'] ?? 'N/A';
            $this->phpMailer->Subject = "Vehicle Pass Renewed - Sticker #{$stickerNumber} - {$appNumber} - CSPC";
            $this->phpMailer->Body = $this->getStickerRenewalTemplate($studentName, $applicationData);
            $this->phpMailer->AltBody = $this->getStickerRenewalPlainText($studentName, $applicationData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Sticker renewal email sent to: {$toEmail} for application {$appNumber}, Sticker #{$stickerNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send sticker renewal email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending sticker renewal email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * HTML template for sticker renewal email
     */
    private function getStickerRenewalTemplate(string $studentName, array $applicationData): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $stickerNumber = htmlspecialchars($applicationData['sticker_number'] ?? 'N/A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        $validFrom = isset($applicationData['valid_from']) ? date('F j, Y', strtotime($applicationData['valid_from'])) : 'N/A';
        $validUntil = isset($applicationData['valid_until']) ? date('F j, Y', strtotime($applicationData['valid_until'])) : 'N/A';
        $renewalNotes = htmlspecialchars($applicationData['renewal_notes'] ?? '');
        $renewedAt = date('F j, Y \\a\\t g:i A');
        
        // Build renewal notes section if provided
        $notesSection = '';
        if (!empty($renewalNotes)) {
            $notesSection = <<<NOTES
                            
                            <!-- Renewal Notes Section -->
                            <div style="background: #eff6ff; border-left: 4px solid #6366f1; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #4338ca; font-size: 16px; font-weight: bold;">📝 Admin Notes:</h3>
                                <p style="margin: 0; color: #3730a3; font-size: 14px; line-height: 1.6;">{$renewalNotes}</p>
                            </div>
NOTES;
        }
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Pass Renewed</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">🔄 Vehicle Pass Renewed!</h1>
                            <p style="margin: 10px 0 0; color: #d1fae5; font-size: 16px;">Your sticker validity has been extended</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Great news! Your vehicle pass sticker <strong>#{$stickerNumber}</strong> for application <strong>{$appNumber}</strong> has been renewed by the Admin.
                            </p>
                            
                            <!-- New Validity Highlight -->
                            <div style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 2px solid #10b981; border-radius: 8px; padding: 25px; margin: 20px 0; text-align: center;">
                                <div style="background: #ffffff; border-radius: 6px; padding: 20px; display: inline-block; min-width: 300px;">
                                    <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">New Validity Period</p>
                                    <h2 style="margin: 0 0 5px; color: #10b981; font-size: 20px; font-weight: bold;">{$validFrom}</h2>
                                    <p style="margin: 0 0 5px; color: #6b7280; font-size: 14px;">to</p>
                                    <h2 style="margin: 0; color: #10b981; font-size: 20px; font-weight: bold;">{$validUntil}</h2>
                                </div>
                            </div>
                            
                            <!-- Vehicle Pass Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #10b981; font-size: 18px; font-weight: bold;">Vehicle Pass Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Sticker Number:</td>
                                        <td style="color: #10b981; font-size: 16px; font-weight: bold; text-align: right; padding: 8px 0;">#{$stickerNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Valid From:</td>
                                        <td style="color: #10b981; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$validFrom}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Valid Until:</td>
                                        <td style="color: #10b981; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$validUntil}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Renewed At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$renewedAt}</td>
                                    </tr>
                                </table>
                            </div>
{$notesSection}
                            <!-- Important Information -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">📋 Important Reminders:</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Your existing sticker remains valid - no need for a new sticker</li>
                                    <li>Keep your sticker visible on your vehicle at all times</li>
                                    <li>Follow all campus traffic rules and regulations</li>
                                    <li>Your vehicle pass is now valid until {$validUntil}</li>
                                </ul>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>💡 Tip:</strong> Save this email as your renewal confirmation. You can also view your updated vehicle pass details in your ProdAxSys account.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                Thank you for your continued compliance with campus vehicle regulations. If you have any questions, please visit the GSU Office during office hours.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                Production and Auxiliary Services<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * Plain text template for sticker renewal email
     */
    private function getStickerRenewalPlainText(string $studentName, array $applicationData): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $stickerNumber = $applicationData['sticker_number'] ?? 'N/A';
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        $validFrom = isset($applicationData['valid_from']) ? date('F j, Y', strtotime($applicationData['valid_from'])) : 'N/A';
        $validUntil = isset($applicationData['valid_until']) ? date('F j, Y', strtotime($applicationData['valid_until'])) : 'N/A';
        $renewalNotes = $applicationData['renewal_notes'] ?? '';
        $renewedAt = date('F j, Y \\a\\t g:i A');
        
        $notesText = !empty($renewalNotes) ? "\nADMIN NOTES:\n{$renewalNotes}\n" : '';
        
        return <<<TEXT
VEHICLE PASS RENEWED - STICKER #{$stickerNumber}

Dear {$studentName},

Great news! Your vehicle pass sticker #{$stickerNumber} for application {$appNumber} has been renewed by the Admin.

NEW VALIDITY PERIOD:
Valid From: {$validFrom}
Valid Until: {$validUntil}

VEHICLE PASS DETAILS:
Application Number: {$appNumber}
Sticker Number: #{$stickerNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}
Renewed At: {$renewedAt}
{$notesText}
IMPORTANT REMINDERS:
- Your existing sticker remains valid - no need for a new sticker
- Keep your sticker visible on your vehicle at all times
- Follow all campus traffic rules and regulations
- Your vehicle pass is now valid until {$validUntil}

TIP: Save this email as your renewal confirmation. You can also view your updated vehicle pass details in your ProdAxSys account.

Thank you for your continued compliance with campus vehicle regulations. If you have any questions, please visit the GSU Office during office hours.

---
Camarines Sur Polytechnic Colleges
Production and Auxiliary Services
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Send vehicle pass payment completed email
     * Triggered when cashier enters OR number for a vehicle pass
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $applicationData Vehicle pass application information with OR number
     * @return bool Success status
     */
    public function sendPaymentCompletedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC GSU Office');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $appNumber = $applicationData['application_number'] ?? 'VP-' . ($applicationData['id'] ?? 'N/A');
            $orNumber = $applicationData['or_number'] ?? 'N/A';
            $this->phpMailer->Subject = "Payment Confirmed - {$appNumber} - CSPC GSU";
            $this->phpMailer->Body = $this->getPaymentCompletedTemplate($studentName, $applicationData);
            $this->phpMailer->AltBody = $this->getPaymentCompletedPlainText($studentName, $applicationData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[VEHICLE-PASS-EMAIL] Payment completed email sent to: {$toEmail} for application {$appNumber}, OR: {$orNumber}");
            } else {
                log_message('error', "[VEHICLE-PASS-EMAIL] Failed to send payment completed email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[VEHICLE-PASS-EMAIL] Error sending payment completed email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * HTML template for payment completed email
     */
    private function getPaymentCompletedTemplate(string $studentName, array $applicationData): string
    {
        $appNumber = htmlspecialchars($applicationData['application_number'] ?? 'VP-' . $applicationData['id']);
        $orNumber = htmlspecialchars($applicationData['or_number'] ?? 'N/A');
        $paymentDate = isset($applicationData['payment_completed_at']) ? date('F j, Y \\a\\t g:i A', strtotime($applicationData['payment_completed_at'])) : date('F j, Y \\a\\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = htmlspecialchars($applicationData['plate_number'] ?? 'N/A');
        $price = isset($applicationData['price']) ? number_format($applicationData['price'], 2) : '0.00';
        $stickerNumber = htmlspecialchars($applicationData['sticker_number'] ?? 'Pending Assignment');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmed</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">💳 Payment Confirmed!</h1>
                            <p style="margin: 10px 0 0; color: #d1fae5; font-size: 16px;">Your vehicle pass payment has been received</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                We are pleased to confirm that your payment for vehicle pass application <strong>{$appNumber}</strong> has been successfully processed.
                            </p>
                            
                            <!-- OR Number Highlight -->
                            <div style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 2px solid #10b981; border-radius: 8px; padding: 25px; margin: 20px 0; text-align: center;">
                                <div style="background: #ffffff; border-radius: 6px; padding: 20px; display: inline-block; min-width: 250px;">
                                    <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Official Receipt Number</p>
                                    <h2 style="margin: 0; color: #10b981; font-size: 32px; font-weight: bold; letter-spacing: 2px;">{$orNumber}</h2>
                                </div>
                            </div>
                            
                            <!-- Payment Details Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 20px; margin: 20px 0;">
                                <h2 style="margin: 0 0 15px; color: #10b981; font-size: 18px; font-weight: bold;">Payment Details</h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Application Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$appNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">OR Number:</td>
                                        <td style="color: #10b981; font-size: 16px; font-weight: bold; text-align: right; padding: 8px 0;">{$orNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Vehicle:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$vehicleInfo}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Plate Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$plateNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Sticker Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 8px 0;">{$stickerNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Amount Paid:</td>
                                        <td style="color: #10b981; font-size: 18px; font-weight: bold; text-align: right; padding: 8px 0;">₱{$price}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 8px 0;">Payment Date:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 8px 0;">{$paymentDate}</td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">📋 What's Next:</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Your vehicle pass sticker will be assigned by Admin</li>
                                    <li>You will receive another notification when the sticker is ready</li>
                                    <li>Collect your sticker from the GSU Office</li>
                                    <li>After attaching the sticker, upload placement proof</li>
                                    <li>GSU will verify and fully approve your pass</li>
                                </ul>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>💡 Tip:</strong> Keep this email and your Official Receipt for your records. You may need to present the OR number for reference.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                Thank you for your payment! If you have any questions, please visit the GSU Office during office hours.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 30px; text-align: center; border-radius: 0 0 8px 8px; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">
                                <strong>Camarines Sur Polytechnic Colleges</strong><br>
                                General Services Unit (GSU)<br>
                                Nabua, Camarines Sur
                            </p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                This is an automated email. Please do not reply directly to this message.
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
     * Plain text template for payment completed email
     */
    private function getPaymentCompletedPlainText(string $studentName, array $applicationData): string
    {
        $appNumber = $applicationData['application_number'] ?? 'VP-' . $applicationData['id'];
        $orNumber = $applicationData['or_number'] ?? 'N/A';
        $paymentDate = isset($applicationData['payment_completed_at']) ? date('F j, Y \\a\\t g:i A', strtotime($applicationData['payment_completed_at'])) : date('F j, Y \\a\\t g:i A');
        $vehicleInfo = trim(($applicationData['vehicle_make'] ?? '') . ' ' . ($applicationData['vehicle_model'] ?? ''));
        $plateNumber = $applicationData['plate_number'] ?? 'N/A';
        $price = isset($applicationData['price']) ? number_format($applicationData['price'], 2) : '0.00';
        $stickerNumber = $applicationData['sticker_number'] ?? 'Pending Assignment';
        
        return <<<TEXT
PAYMENT CONFIRMED - VEHICLE PASS

Dear {$studentName},

We are pleased to confirm that your payment for vehicle pass application {$appNumber} has been successfully processed.

OFFICIAL RECEIPT NUMBER: {$orNumber}

PAYMENT DETAILS:
Application Number: {$appNumber}
OR Number: {$orNumber}
Vehicle: {$vehicleInfo}
Plate Number: {$plateNumber}
Sticker Number: {$stickerNumber}
Amount Paid: ₱{$price}
Payment Date: {$paymentDate}

WHAT'S NEXT:
- Your vehicle pass sticker will be assigned by Admin
- You will receive another notification when the sticker is ready
- Collect your sticker from the GSU Office
- After attaching the sticker, upload placement proof
- GSU will verify and fully approve your pass

TIP: Keep this email and your Official Receipt for your records. You may need to present the OR number for reference.

Thank you for your payment! If you have any questions, please visit the GSU Office during office hours.

---
Camarines Sur Polytechnic Colleges
General Services Unit (GSU)
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }
}
