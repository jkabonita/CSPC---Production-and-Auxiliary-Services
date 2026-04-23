<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
use Config\Email as EmailConfig;

/**
 * Order Email Service
 * Handles all email communications for Order updates
 * 
 * Email Triggers:
 * 1. Order Confirmed - Admin confirms order, student receives email
 * 2. Order Ready for Pickup - Admin marks ready, student receives email with QR code info
 * 3. Order Completed - Admin completes order, student receives receipt confirmation
 * 4. Order Cancelled - Admin cancels order, student receives cancellation notice
 * 
 * This service works alongside ComprehensiveNotificationService:
 * - ComprehensiveNotificationService: Creates in-app notifications
 * - OrderEmailService: Sends email notifications
 * 
 * Integration: Call this service from Admin/Orders controller after each status update
 */
class OrderEmailService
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
            
            // Set timeout to detect SMTP blocking faster
            $this->phpMailer->Timeout = 10;
            
            // SSL options for compatibility
            $this->phpMailer->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ];
            
            // Content settings
            $this->phpMailer->isHTML(true);
            $this->phpMailer->CharSet = 'UTF-8';
            
            // Anti-spam headers
            $this->phpMailer->addCustomHeader('X-Mailer', 'ProdAxSys-Orders-v1.0');
            $this->phpMailer->addCustomHeader('X-Priority', '2'); // High priority for order notifications
            $this->phpMailer->addCustomHeader('X-MSMail-Priority', 'High');
            
            log_message('info', '[ORDER-EMAIL] PHPMailer initialized with SMTP: ' . $this->config->SMTPHost . ':' . $this->config->SMTPPort);
            
        } catch (Exception $e) {
            log_message('error', '[ORDER-EMAIL] PHPMailer initialization error: ' . $e->getMessage());
        }
    }

    // ================================
    // PUBLIC EMAIL METHODS
    // ================================

    /**
     * Send order confirmed email
     * Triggered when admin confirms an order
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $orderData Order information
     * @return bool Success status
     */
    public function sendOrderConfirmedEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $orderNumber = $orderData['order_number'] ?? '#' . ($orderData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Order Confirmed - {$orderNumber} - ProdAxSys";
            $this->phpMailer->Body = $this->getOrderConfirmedTemplate($studentName, $orderData);
            $this->phpMailer->AltBody = $this->getOrderConfirmedPlainText($studentName, $orderData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[ORDER-EMAIL] Order confirmed email sent to: {$toEmail} for order {$orderNumber}");
            } else {
                log_message('error', "[ORDER-EMAIL] Failed to send order confirmed email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[ORDER-EMAIL] Error sending order confirmed email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send order ready for pickup email
     * Triggered when admin marks order as ready
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $orderData Order information with QR code details
     * @return bool Success status
     */
    public function sendOrderReadyEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            // Attach QR code image if available
            if (!empty($orderData['qr_code_path'])) {
                // qr_code_path is now absolute path from helper
                $qrImagePath = $orderData['qr_code_path'];
                
                log_message('info', "[ORDER-EMAIL] Attempting to attach QR code: {$qrImagePath}");
                log_message('info', "[ORDER-EMAIL] File exists: " . (file_exists($qrImagePath) ? 'YES' : 'NO'));
                
                if (file_exists($qrImagePath)) {
                    $this->phpMailer->addEmbeddedImage($qrImagePath, 'qr_code_image', 'qr_code.png');
                    log_message('info', "[ORDER-EMAIL] QR code image attached successfully: {$qrImagePath}");
                } else {
                    log_message('error', "[ORDER-EMAIL] QR code image file NOT FOUND: {$qrImagePath}");
                }
            } else {
                log_message('warning', "[ORDER-EMAIL] No QR code path provided in order data");
            }
            
            $orderNumber = $orderData['order_number'] ?? '#' . ($orderData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Order Ready for Pickup - {$orderNumber} - ProdAxSys";
            $this->phpMailer->Body = $this->getOrderReadyTemplate($studentName, $orderData);
            $this->phpMailer->AltBody = $this->getOrderReadyPlainText($studentName, $orderData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[ORDER-EMAIL] Order ready email sent to: {$toEmail} for order {$orderNumber}");
            } else {
                log_message('error', "[ORDER-EMAIL] Failed to send order ready email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[ORDER-EMAIL] Error sending order ready email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send order completed email
     * Triggered when admin completes an order
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $orderData Order information with completion details
     * @return bool Success status
     */
    public function sendOrderCompletedEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $orderNumber = $orderData['order_number'] ?? '#' . ($orderData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Order Completed - {$orderNumber} - ProdAxSys";
            $this->phpMailer->Body = $this->getOrderCompletedTemplate($studentName, $orderData);
            $this->phpMailer->AltBody = $this->getOrderCompletedPlainText($studentName, $orderData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[ORDER-EMAIL] Order completed email sent to: {$toEmail} for order {$orderNumber}");
            } else {
                log_message('error', "[ORDER-EMAIL] Failed to send order completed email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[ORDER-EMAIL] Error sending order completed email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send order cancelled email
     * Triggered when admin cancels an order
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $orderData Order information with cancellation reason
     * @return bool Success status
     */
    public function sendOrderCancelledEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $orderNumber = $orderData['order_number'] ?? '#' . ($orderData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Order Cancelled - {$orderNumber} - ProdAxSys";
            $this->phpMailer->Body = $this->getOrderCancelledTemplate($studentName, $orderData);
            $this->phpMailer->AltBody = $this->getOrderCancelledPlainText($studentName, $orderData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[ORDER-EMAIL] Order cancelled email sent to: {$toEmail} for order {$orderNumber}");
            } else {
                log_message('error', "[ORDER-EMAIL] Failed to send order cancelled email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[ORDER-EMAIL] Error sending order cancelled email: " . $e->getMessage());
            return false;
        }
    }

    // ================================
    // HTML EMAIL TEMPLATES
    // ================================

    /**
     * Format order items with variations for email display
     * @param array $items Order items array
     * @param string $format 'html' or 'text'
     * @return string Formatted items list
     */
    private function formatOrderItems(array $items, string $format = 'html'): string
    {
        if (empty($items)) {
            return $format === 'html' ? '<p style="color: #6b7280; font-style: italic;">No items</p>' : 'No items';
        }
        
        $output = '';
        
        if ($format === 'html') {
            $output = '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; margin: 15px 0;">';
            $output .= '<thead><tr>';
            $output .= '<th style="padding: 12px 8px; text-align: left; color: #6b7280; font-size: 12px; font-weight: 600; border-bottom: 2px solid #e5e7eb; text-transform: uppercase;">Item</th>';
            $output .= '<th style="padding: 12px 8px; text-align: center; color: #6b7280; font-size: 12px; font-weight: 600; border-bottom: 2px solid #e5e7eb; text-transform: uppercase;">Qty</th>';
            $output .= '<th style="padding: 12px 8px; text-align: right; color: #6b7280; font-size: 12px; font-weight: 600; border-bottom: 2px solid #e5e7eb; text-transform: uppercase;">Price</th>';
            $output .= '</tr></thead><tbody>';
            
            foreach ($items as $item) {
                $productName = htmlspecialchars($item['product_name'] ?? 'Product');
                $quantity = (int)($item['quantity'] ?? 1);
                $unitPrice = (float)($item['price'] ?? 0);
                $itemTotal = number_format($unitPrice * $quantity, 2);
                
                // Parse variations
                $variationText = $this->parseVariations($item['selected_variations'] ?? null, 'html');
                
                $output .= '<tr>';
                $output .= "<td style='padding: 12px 8px; color: #374151; border-bottom: 1px solid #f3f4f6;'>";
                $output .= "<span style='font-weight: 600;'>{$productName}</span>";
                if (!empty($variationText)) {
                    $output .= "<br><span style='font-size: 12px; color: #6b7280;'>{$variationText}</span>";
                }
                $output .= '</td>';
                $output .= "<td style='padding: 12px 8px; color: #374151; text-align: center; border-bottom: 1px solid #f3f4f6;'>{$quantity}</td>";
                $output .= "<td style='padding: 12px 8px; color: #374151; text-align: right; border-bottom: 1px solid #f3f4f6;'>₱{$itemTotal}</td>";
                $output .= '</tr>';
            }
            
            $output .= '</tbody></table>';
        } else {
            // Plain text format
            foreach ($items as $item) {
                $productName = $item['product_name'] ?? 'Product';
                $quantity = (int)($item['quantity'] ?? 1);
                $unitPrice = (float)($item['price'] ?? 0);
                $itemTotal = number_format($unitPrice * $quantity, 2);
                
                // Parse variations
                $variationText = $this->parseVariations($item['selected_variations'] ?? null, 'text');
                
                $output .= "- {$productName}";
                if (!empty($variationText)) {
                    $output .= " ({$variationText})";
                }
                $output .= " × {$quantity} - ₱{$itemTotal}\n";
            }
        }
        
        return $output;
    }
    
    /**
     * Parse variations JSON into readable format
     * @param mixed $variations JSON string or array
     * @param string $format 'html' or 'text'
     * @return string Formatted variations
     */
    private function parseVariations($variations, string $format = 'html'): string
    {
        if (empty($variations)) {
            return '';
        }
        
        // Parse JSON if string
        if (is_string($variations)) {
            $variations = json_decode($variations, true);
        }
        
        if (!is_array($variations) || empty($variations)) {
            return '';
        }
        
        $parts = [];
        foreach ($variations as $variation) {
            if (isset($variation['option_name'])) {
                // Get variation type name if available
                $typeName = $variation['variation_name'] ?? '';
                $optionName = $variation['option_name'];
                
                if (!empty($typeName)) {
                    $parts[] = "{$typeName}: {$optionName}";
                } else {
                    $parts[] = $optionName;
                }
            }
        }
        
        if (empty($parts)) {
            return '';
        }
        
        return implode($format === 'html' ? ' &bull; ' : ' | ', $parts);
    }

    /**
     * HTML template for order confirmed email
     */
    private function getOrderConfirmedTemplate(string $studentName, array $orderData): string
    {
        $orderNumber = htmlspecialchars($orderData['order_number'] ?? '#' . $orderData['id']);
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $confirmedAt = isset($orderData['confirmed_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['confirmed_at'])) : date('F j, Y \a\t g:i A');
        $pickupLocation = htmlspecialchars($orderData['pickup_location'] ?? 'CSPC - Production and Auxiliary Services');
        
        // Build items list with variations
        $itemsHtml = $this->formatOrderItems($orderData['items'] ?? [], 'html');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">✓ Order Confirmed!</h1>
                            <p style="margin: 10px 0 0; color: #d1fae5; font-size: 16px;">Your order is being prepared</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Great news! Your order <strong style="color: #10b981;">{$orderNumber}</strong> has been confirmed by our team and is now being prepared.
                            </p>
                            
                            <!-- Order Summary Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin: 20px 0;">
                                <h2 style="margin: 0 0 20px; color: #10b981; font-size: 18px; font-weight: bold; display: flex; align-items: center;">
                                    <span style="background: #10b981; color: white; width: 24px; height: 24px; border-radius: 50%; display: inline-block; text-align: center; line-height: 24px; font-size: 14px; margin-right: 10px;">✓</span>
                                    Order Summary
                                </h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 20px;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Order Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$orderNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Confirmed At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$confirmedAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Pickup Location:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$pickupLocation}</td>
                                    </tr>
                                </table>
                                
                                <h3 style="margin: 20px 0 10px; color: #374151; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Order Items</h3>
                                {$itemsHtml}
                                
                                <div style="border-top: 2px solid #10b981; margin-top: 15px; padding-top: 15px;">
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="color: #111827; font-size: 16px; font-weight: bold;">Total Amount:</td>
                                            <td style="color: #10b981; font-size: 20px; font-weight: bold; text-align: right;">₱{$totalAmount}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">What's Next?</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Your order is currently being prepared by our team</li>
                                    <li>Estimated preparation time: <strong>15-30 minutes</strong></li>
                                    <li>You'll receive another email when your order is ready for pickup</li>
                                    <li>Please bring your QR code when picking up your order</li>
                                </ul>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                If you have any questions or concerns about your order, please don't hesitate to contact us.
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
     * HTML template for order ready for pickup email
     */
    private function getOrderReadyTemplate(string $studentName, array $orderData): string
    {
        $orderNumber = htmlspecialchars($orderData['order_number'] ?? '#' . $orderData['id']);
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $readyAt = isset($orderData['ready_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['ready_at'])) : date('F j, Y \a\t g:i A');
        $pickupLocation = htmlspecialchars($orderData['pickup_location'] ?? 'CSPC - Production and Auxiliary Services');
        $qrExpiresIn = $orderData['qr_expires_in_days'] ?? 7;
        
        // Build items list with variations
        $itemsHtml = $this->formatOrderItems($orderData['items'] ?? [], 'html');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0;">
    <title>Order Ready for Pickup</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">Order Ready for Pickup!</h1>
                            <p style="margin: 10px 0 0; color: #dbeafe; font-size: 16px;">Please collect your order</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Excellent news! Your order <strong>{$orderNumber}</strong> is now ready for pickup!
                            </p>
                            
                            <!-- Order Summary Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin: 20px 0;">
                                <h2 style="margin: 0 0 20px; color: #3b82f6; font-size: 18px; font-weight: bold;">
                                    📦 Order Details
                                </h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 20px;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Order Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$orderNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Ready At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$readyAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Pickup Location:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$pickupLocation}</td>
                                    </tr>
                                </table>
                                
                                <h3 style="margin: 20px 0 10px; color: #374151; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Order Items</h3>
                                {$itemsHtml}
                                
                                <div style="border-top: 2px solid #3b82f6; margin-top: 15px; padding-top: 15px;">
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="color: #111827; font-size: 16px; font-weight: bold;">Total Amount:</td>
                                            <td style="color: #3b82f6; font-size: 20px; font-weight: bold; text-align: right;">₱{$totalAmount}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- QR Code Image -->
                            <div style="text-align: center; margin: 30px 0;">
                                <div style="background: #ffffff; border: 3px solid #3b82f6; border-radius: 12px; padding: 20px; display: inline-block; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                                    <img src="cid:qr_code_image" alt="Order QR Code" style="max-width: 300px; height: auto; display: block;" />
                                </div>
                                <p style="margin: 15px 0 0; color: #374151; font-size: 14px; font-weight: 600;">
                                    Show this QR code at pickup
                                </p>
                                <p style="margin: 5px 0 0; color: #6b7280; font-size: 12px;">
                                    Order #{$orderNumber}
                                </p>
                            </div>
                            
                            <!-- Pickup Instructions -->
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #92400e; font-size: 16px; font-weight: bold;">Important Pickup Instructions</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #92400e; font-size: 14px; line-height: 1.8;">
                                    <li>Please proceed to <strong>{$pickupLocation}</strong></li>
                                    <li>Present your QR code to our staff for verification</li>
                                    <li>Your QR code expires in <strong>{$qrExpiresIn} days</strong></li>
                                    <li>Please collect your order within this timeframe</li>
                                </ul>
                            </div>
                            
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #1e40af; font-size: 14px; line-height: 1.6;">
                                    <strong>How to access your QR code:</strong><br>
                                    1. Log in to your ProdAxSys account<br>
                                    2. Go to "My Orders"<br>
                                    3. Select this order to view and present your QR code
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                We're looking forward to serving you. Thank you for choosing CSPC Production and Auxiliary Services!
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
     * HTML template for order completed email
     */
    private function getOrderCompletedTemplate(string $studentName, array $orderData): string
    {
        $orderNumber = htmlspecialchars($orderData['order_number'] ?? '#' . $orderData['id']);
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $completedAt = isset($orderData['payment_completed_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['payment_completed_at'])) : date('F j, Y \a\t g:i A');
        $orNumber = htmlspecialchars($orderData['or_number'] ?? '');
        
        // Build OR Number row if available
        $orNumberRow = '';
        if (!empty($orNumber)) {
            $orNumberRow = '
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Official Receipt (OR):</td>
                                        <td style="color: #16a34a; font-size: 14px; font-weight: bold; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">' . $orNumber . '</td>
                                    </tr>';
        }
        
        // Build items list with variations
        $itemsHtml = $this->formatOrderItems($orderData['items'] ?? [], 'html');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Completed</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">Order Completed!</h1>
                            <p style="margin: 10px 0 0; color: #dcfce7; font-size: 16px;">Thank you for your purchase</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Your order <strong>{$orderNumber}</strong> has been successfully completed. We hope you're satisfied with your purchase!
                            </p>
                            
                            <!-- Receipt Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin: 20px 0;">
                                <h2 style="margin: 0 0 20px; color: #16a34a; font-size: 18px; font-weight: bold;">
                                    🧾 Order Receipt
                                </h2>
                                
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; margin-bottom: 20px;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Order Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$orderNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Completed At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$completedAt}</td>
                                    </tr>{$orNumberRow}
                                </table>
                                
                                <h3 style="margin: 20px 0 10px; color: #374151; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Items Purchased</h3>
                                {$itemsHtml}
                                
                                <div style="border-top: 2px solid #16a34a; margin-top: 15px; padding-top: 15px;">
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="color: #111827; font-size: 16px; font-weight: bold;">Total Paid:</td>
                                            <td style="color: #16a34a; font-size: 20px; font-weight: bold; text-align: right;">₱{$totalAmount}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Thank You Message -->
                            <div style="background: #dcfce7; border-left: 4px solid #16a34a; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #166534; font-size: 14px; line-height: 1.6;">
                                    <strong>Thank you for choosing CSPC Production and Auxiliary Services!</strong><br>
                                    We appreciate your business and look forward to serving you again.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                If you have any questions or feedback about your order, please don't hesitate to contact us.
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
     * HTML template for order cancelled email
     */
    private function getOrderCancelledTemplate(string $studentName, array $orderData): string
    {
        $orderNumber = htmlspecialchars($orderData['order_number'] ?? '#' . $orderData['id']);
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $cancelledAt = isset($orderData['cancelled_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['cancelled_at'])) : date('F j, Y \a\t g:i A');
        $reason = htmlspecialchars($orderData['cancellation_reason'] ?? 'Administrative decision');
        
        // Build items list with variations
        $itemsHtml = $this->formatOrderItems($orderData['items'] ?? [], 'html');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Cancelled</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">Order Cancelled</h1>
                            <p style="margin: 10px 0 0; color: #fee2e2; font-size: 16px;">We're sorry for any inconvenience</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                We regret to inform you that your order <strong>{$orderNumber}</strong> has been cancelled.
                            </p>
                            
                            <!-- Cancellation Details -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin: 20px 0;">
                                <h2 style="margin: 0 0 20px; color: #dc2626; font-size: 18px; font-weight: bold;">
                                    ❌ Cancellation Details
                                </h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 20px;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Order Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$orderNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Cancelled At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$cancelledAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb; vertical-align: top;">Reason:</td>
                                        <td style="color: #dc2626; font-size: 14px; font-weight: 500; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$reason}</td>
                                    </tr>
                                </table>
                                
                                <h3 style="margin: 20px 0 10px; color: #374151; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Cancelled Items</h3>
                                {$itemsHtml}
                                
                                <div style="border-top: 2px solid #dc2626; margin-top: 15px; padding-top: 15px;">
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="color: #111827; font-size: 16px; font-weight: bold;">Order Amount:</td>
                                            <td style="color: #dc2626; font-size: 20px; font-weight: bold; text-align: right; text-decoration: line-through;">₱{$totalAmount}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="background: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #991b1b; font-size: 16px; font-weight: bold;">What Happens Next?</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #991b1b; font-size: 14px; line-height: 1.8;">
                                    <li>This order will not be processed</li>
                                    <li>No payment will be required for this order</li>
                                    <li>You may place a new order at any time</li>
                                    <li>Contact us if you have questions about this cancellation</li>
                                </ul>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                We apologize for any inconvenience this may have caused. If you have any questions or would like to place a new order, please don't hesitate to contact us.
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

    // ================================
    // PLAIN TEXT EMAIL TEMPLATES
    // ================================

    /**
     * Plain text template for order confirmed email
     */
    private function getOrderConfirmedPlainText(string $studentName, array $orderData): string
    {
        $orderNumber = $orderData['order_number'] ?? '#' . $orderData['id'];
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $confirmedAt = isset($orderData['confirmed_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['confirmed_at'])) : date('F j, Y \a\t g:i A');
        $pickupLocation = $orderData['pickup_location'] ?? 'CSPC - Production and Auxiliary Services';
        
        // Build items list with variations
        $itemsText = $this->formatOrderItems($orderData['items'] ?? [], 'text');
        
        return <<<TEXT
ORDER CONFIRMED

Dear {$studentName},

Great news! Your order {$orderNumber} has been confirmed by our team and is now being prepared.

ORDER SUMMARY:
Order Number: {$orderNumber}
Confirmed At: {$confirmedAt}
Pickup Location: {$pickupLocation}

ORDER ITEMS:
{$itemsText}
Total Amount: ₱{$totalAmount}

WHAT'S NEXT?
- Your order is currently being prepared by our team
- Estimated preparation time: 15-30 minutes
- You'll receive another email when your order is ready for pickup
- Please bring your QR code when picking up your order

If you have any questions or concerns about your order, please don't hesitate to contact us.

---
Camarines Sur Polytechnic Colleges
Production and Auxiliary Services
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Plain text template for order ready for pickup email
     */
    private function getOrderReadyPlainText(string $studentName, array $orderData): string
    {
        $orderNumber = $orderData['order_number'] ?? '#' . $orderData['id'];
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $readyAt = isset($orderData['ready_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['ready_at'])) : date('F j, Y \a\t g:i A');
        $pickupLocation = $orderData['pickup_location'] ?? 'CSPC - Production and Auxiliary Services';
        $qrExpiresIn = $orderData['qr_expires_in_days'] ?? 7;
        
        // Build items list with variations
        $itemsText = $this->formatOrderItems($orderData['items'] ?? [], 'text');
        
        return <<<TEXT
ORDER READY FOR PICKUP

Dear {$studentName},

Excellent news! Your order {$orderNumber} is now ready for pickup!

ORDER DETAILS:
Order Number: {$orderNumber}
Ready At: {$readyAt}
Pickup Location: {$pickupLocation}

ORDER ITEMS:
{$itemsText}
Total Amount: ₱{$totalAmount}

IMPORTANT PICKUP INSTRUCTIONS:
- Please proceed to {$pickupLocation}
- Present your QR code to our staff for verification
- Your QR code expires in {$qrExpiresIn} days
- Please collect your order within this timeframe

HOW TO ACCESS YOUR QR CODE:
1. Log in to your ProdAxSys account
2. Go to "My Orders"
3. Select this order to view and present your QR code

We're looking forward to serving you. Thank you for choosing CSPC Production and Auxiliary Services!

---
Camarines Sur Polytechnic Colleges
Production and Auxiliary Services
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Plain text template for order completed email
     */
    private function getOrderCompletedPlainText(string $studentName, array $orderData): string
    {
        $orderNumber = $orderData['order_number'] ?? '#' . $orderData['id'];
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $completedAt = isset($orderData['payment_completed_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['payment_completed_at'])) : date('F j, Y \a\t g:i A');
        $orNumber = $orderData['or_number'] ?? '';
        
        // Build items list with variations
        $itemsText = $this->formatOrderItems($orderData['items'] ?? [], 'text');
        
        // Build OR Number line if available
        $orNumberLine = !empty($orNumber) ? "Official Receipt (OR): {$orNumber}\n" : '';
        
        return <<<TEXT
ORDER COMPLETED

Dear {$studentName},

Your order {$orderNumber} has been successfully completed. We hope you're satisfied with your purchase!

ORDER RECEIPT:
Order Number: {$orderNumber}
Completed At: {$completedAt}
{$orNumberLine}
ITEMS PURCHASED:
{$itemsText}
Total Paid: ₱{$totalAmount}

Thank you for choosing CSPC Production and Auxiliary Services! We appreciate your business and look forward to serving you again.

If you have any questions or feedback about your order, please don't hesitate to contact us.

---
Camarines Sur Polytechnic Colleges
Production and Auxiliary Services
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Plain text template for order cancelled email
     */
    private function getOrderCancelledPlainText(string $studentName, array $orderData): string
    {
        $orderNumber = $orderData['order_number'] ?? '#' . $orderData['id'];
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $cancelledAt = isset($orderData['cancelled_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['cancelled_at'])) : date('F j, Y \a\t g:i A');
        $reason = $orderData['cancellation_reason'] ?? 'Administrative decision';
        
        // Build items list with variations
        $itemsText = $this->formatOrderItems($orderData['items'] ?? [], 'text');
        
        return <<<TEXT
ORDER CANCELLED

Dear {$studentName},

We regret to inform you that your order {$orderNumber} has been cancelled.

CANCELLATION DETAILS:
Order Number: {$orderNumber}
Cancelled At: {$cancelledAt}
Reason: {$reason}

CANCELLED ITEMS:
{$itemsText}
Order Amount: ₱{$totalAmount} (cancelled)

WHAT HAPPENS NEXT?
- This order will not be processed
- No payment will be required for this order
- You may place a new order at any time
- Contact us if you have questions about this cancellation

We apologize for any inconvenience this may have caused. If you have any questions or would like to place a new order, please don't hesitate to contact us.

---
Camarines Sur Polytechnic Colleges
Production and Auxiliary Services
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Send order placed email
     * Triggered when student places a new order
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $orderData Order information
     * @return bool Success status
     */
    public function sendOrderPlacedEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $orderNumber = $orderData['order_number'] ?? '#' . ($orderData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Order Received - {$orderNumber} - ProdAxSys";
            $this->phpMailer->Body = $this->getOrderPlacedTemplate($studentName, $orderData);
            $this->phpMailer->AltBody = $this->getOrderPlacedPlainText($studentName, $orderData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[ORDER-EMAIL] Order placed email sent to: {$toEmail} for order {$orderNumber}");
            } else {
                log_message('error', "[ORDER-EMAIL] Failed to send order placed email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[ORDER-EMAIL] Error sending order placed email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * HTML template for order placed email
     */
    private function getOrderPlacedTemplate(string $studentName, array $orderData): string
    {
        $orderNumber = htmlspecialchars($orderData['order_number'] ?? '#' . $orderData['id']);
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $placedAt = isset($orderData['created_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['created_at'])) : date('F j, Y \a\t g:i A');
        $pickupLocation = htmlspecialchars($orderData['pickup_location'] ?? 'CSPC - Production and Auxiliary Services');
        
        // Build items list with variations
        $itemsHtml = $this->formatOrderItems($orderData['items'] ?? [], 'html');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Received</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">Order Received!</h1>
                            <p style="margin: 10px 0 0; color: #ede9fe; font-size: 16px;">Thank you for your order</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Thank you for placing your order! We've received your order <strong>{$orderNumber}</strong> and it's now being processed by our team.
                            </p>
                            
                            <!-- Order Summary Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin: 20px 0;">
                                <h2 style="margin: 0 0 20px; color: #8b5cf6; font-size: 18px; font-weight: bold;">
                                    📝 Order Summary
                                </h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 20px;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Order Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$orderNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Order Placed:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$placedAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Pickup Location:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$pickupLocation}</td>
                                    </tr>
                                </table>
                                
                                <h3 style="margin: 20px 0 10px; color: #374151; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Order Items</h3>
                                {$itemsHtml}
                                
                                <div style="border-top: 2px solid #8b5cf6; margin-top: 15px; padding-top: 15px;">
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="color: #111827; font-size: 16px; font-weight: bold;">Total Amount:</td>
                                            <td style="color: #8b5cf6; font-size: 20px; font-weight: bold; text-align: right;">₱{$totalAmount}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">What Happens Next?</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>Our team will review and confirm your order shortly</li>
                                    <li>You'll receive an email notification once your order is confirmed</li>
                                    <li>Another notification will be sent when your order is ready for pickup</li>
                                    <li>Track your order status anytime in your ProdAxSys account</li>
                                </ul>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>Important:</strong> Please check your email regularly for order updates. You can also view your order status in the "My Orders" section of your account.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                If you have any questions about your order, please don't hesitate to contact us.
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
     * Plain text template for order placed email
     */
    private function getOrderPlacedPlainText(string $studentName, array $orderData): string
    {
        $orderNumber = $orderData['order_number'] ?? '#' . $orderData['id'];
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $placedAt = isset($orderData['created_at']) ? date('F j, Y \a\t g:i A', strtotime($orderData['created_at'])) : date('F j, Y \a\t g:i A');
        $pickupLocation = $orderData['pickup_location'] ?? 'CSPC - Production and Auxiliary Services';
        
        // Build items list with variations
        $itemsText = $this->formatOrderItems($orderData['items'] ?? [], 'text');
        
        return <<<TEXT
ORDER RECEIVED

Dear {$studentName},

Thank you for placing your order! We've received your order {$orderNumber} and it's now being processed by our team.

ORDER SUMMARY:
Order Number: {$orderNumber}
Order Placed: {$placedAt}
Pickup Location: {$pickupLocation}

ORDER ITEMS:
{$itemsText}
Total Amount: ₱{$totalAmount}

WHAT HAPPENS NEXT?
- Our team will review and confirm your order shortly
- You'll receive an email notification once your order is confirmed
- Another notification will be sent when your order is ready for pickup
- Track your order status anytime in your ProdAxSys account

IMPORTANT: Please check your email regularly for order updates. You can also view your order status in the "My Orders" section of your account.

If you have any questions about your order, please don't hesitate to contact us.

---
Camarines Sur Polytechnic Colleges
Production and Auxiliary Services
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }

    /**
     * Send order sent to cashier email
     * Triggered when admin submits order to cashier for OR number entry
     * 
     * @param string $toEmail Student email address
     * @param string $studentName Student full name
     * @param array $orderData Order information
     * @return bool Success status
     */
    public function sendOrderSentToCashierEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        try {
            $this->phpMailer->clearAddresses();
            $this->phpMailer->clearAttachments();
            
            $this->phpMailer->setFrom($this->config->fromEmail, 'CSPC Production and Auxiliary Services');
            $this->phpMailer->addReplyTo($this->config->replyToEmail, $this->config->replyToName);
            $this->phpMailer->addAddress($toEmail, $studentName);
            
            $orderNumber = $orderData['order_number'] ?? '#' . ($orderData['id'] ?? 'N/A');
            $this->phpMailer->Subject = "Order Sent to Cashier - {$orderNumber} - ProdAxSys";
            $this->phpMailer->Body = $this->getOrderSentToCashierTemplate($studentName, $orderData);
            $this->phpMailer->AltBody = $this->getOrderSentToCashierPlainText($studentName, $orderData);
            
            $result = $this->phpMailer->send();
            
            if ($result) {
                log_message('info', "[ORDER-EMAIL] Order sent to cashier email sent to: {$toEmail} for order {$orderNumber}");
            } else {
                log_message('error', "[ORDER-EMAIL] Failed to send order sent to cashier email to: {$toEmail}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            log_message('error', "[ORDER-EMAIL] Error sending order sent to cashier email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * HTML template for order sent to cashier email
     */
    private function getOrderSentToCashierTemplate(string $studentName, array $orderData): string
    {
        $orderNumber = htmlspecialchars($orderData['order_number'] ?? '#' . $orderData['id']);
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $sentAt = date('F j, Y \a\t g:i A');
        $pickupLocation = htmlspecialchars($orderData['pickup_location'] ?? 'CSPC - Production and Auxiliary Services');
        
        // Build items list with variations
        $itemsHtml = $this->formatOrderItems($orderData['items'] ?? [], 'html');
        
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Sent to Cashier</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9fafb;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f9fafb; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%); padding: 40px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: bold;">Order Sent to Cashier!</h1>
                            <p style="margin: 10px 0 0; color: #ede9fe; font-size: 16px;">Awaiting payment confirmation</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Dear <strong>{$studentName}</strong>,
                            </p>
                            
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px; line-height: 1.6;">
                                Great news! Your order <strong>{$orderNumber}</strong> has been verified and sent to our cashier for payment processing.
                            </p>
                            
                            <!-- Order Summary Box -->
                            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin: 20px 0;">
                                <h2 style="margin: 0 0 20px; color: #7c3aed; font-size: 18px; font-weight: bold;">
                                    💳 Order Summary
                                </h2>
                                
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 20px;">
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Order Number:</td>
                                        <td style="color: #111827; font-size: 14px; font-weight: bold; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$orderNumber}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Submitted At:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$sentAt}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #6b7280; font-size: 14px; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">Pickup Location:</td>
                                        <td style="color: #111827; font-size: 14px; text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb;">{$pickupLocation}</td>
                                    </tr>
                                </table>
                                
                                <h3 style="margin: 20px 0 10px; color: #374151; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Order Items</h3>
                                {$itemsHtml}
                                
                                <div style="border-top: 2px solid #7c3aed; margin-top: 15px; padding-top: 15px;">
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="color: #111827; font-size: 16px; font-weight: bold;">Total Amount:</td>
                                            <td style="color: #7c3aed; font-size: 20px; font-weight: bold; text-align: right;">₱{$totalAmount}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Status Timeline -->
                            <div style="background: #ede9fe; border-left: 4px solid #7c3aed; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #5b21b6; font-size: 16px; font-weight: bold;">Current Status: Awaiting OR Entry</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #5b21b6; font-size: 14px; line-height: 1.8;">
                                    <li>✅ Order verified by admin</li>
                                    <li>✅ Items confirmed and ready</li>
                                    <li>⏳ <strong>Waiting for cashier to record Official Receipt (OR) number</strong></li>
                                    <li>⬜ Payment confirmation pending</li>
                                </ul>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="margin: 0 0 10px; color: #1e40af; font-size: 16px; font-weight: bold;">What Happens Next?</h3>
                                <ul style="margin: 0; padding-left: 20px; color: #1e40af; font-size: 14px; line-height: 1.8;">
                                    <li>The cashier will enter your Official Receipt (OR) number</li>
                                    <li>Once payment is confirmed, your order will be marked as completed</li>
                                    <li>You will receive a final confirmation email with your receipt</li>
                                    <li>You can track your order status in your ProdAxSys account</li>
                                </ul>
                            </div>
                            
                            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.6;">
                                    <strong>Important:</strong> If you haven't completed payment yet, please proceed to the cashier at {$pickupLocation} to pay for your order and receive your Official Receipt.
                                </p>
                            </div>
                            
                            <p style="margin: 20px 0 0; color: #374151; font-size: 14px; line-height: 1.6;">
                                Thank you for your patience. If you have any questions, please contact our staff.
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
     * Plain text template for order sent to cashier email
     */
    private function getOrderSentToCashierPlainText(string $studentName, array $orderData): string
    {
        $orderNumber = $orderData['order_number'] ?? '#' . $orderData['id'];
        $totalAmount = number_format($orderData['total_amount'] ?? 0, 2);
        $sentAt = date('F j, Y \a\t g:i A');
        $pickupLocation = $orderData['pickup_location'] ?? 'CSPC - Production and Auxiliary Services';
        
        // Build items list with variations
        $itemsText = $this->formatOrderItems($orderData['items'] ?? [], 'text');
        
        return <<<TEXT
ORDER SENT TO CASHIER

Dear {$studentName},

Great news! Your order {$orderNumber} has been verified and sent to our cashier for payment processing.

ORDER SUMMARY:
Order Number: {$orderNumber}
Submitted At: {$sentAt}
Pickup Location: {$pickupLocation}

ORDER ITEMS:
{$itemsText}
Total Amount: ₱{$totalAmount}

CURRENT STATUS: Awaiting OR Entry
✅ Order verified by admin
✅ Items confirmed and ready
⏳ Waiting for cashier to record Official Receipt (OR) number
⬜ Payment confirmation pending

WHAT HAPPENS NEXT?
- The cashier will enter your Official Receipt (OR) number
- Once payment is confirmed, your order will be marked as completed
- You will receive a final confirmation email with your receipt
- You can track your order status in your ProdAxSys account

IMPORTANT: If you haven't completed payment yet, please proceed to the cashier at {$pickupLocation} to pay for your order and receive your Official Receipt.

Thank you for your patience. If you have any questions, please contact our staff.

---
Camarines Sur Polytechnic Colleges
Production and Auxiliary Services
Nabua, Camarines Sur

This is an automated email. Please do not reply directly to this message.
TEXT;
    }
}
