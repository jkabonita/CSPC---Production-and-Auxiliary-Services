<?php

namespace App\Services;

/** All automated order notifications, including the recorded payment receipt. */
class OrderEmailService extends TransactionalEmailService
{
    public function sendOrderConfirmedEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        return $this->sendOrder($toEmail, $studentName, $orderData, 'confirmed');
    }

    public function sendOrderReadyEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        return $this->sendOrder($toEmail, $studentName, $orderData, 'ready');
    }

    public function sendOrderCompletedEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        return $this->sendOrder($toEmail, $studentName, $orderData, 'completed');
    }

    public function sendOrderCancelledEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        return $this->sendOrder($toEmail, $studentName, $orderData, 'cancelled');
    }

    public function sendOrderPlacedEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        return $this->sendOrder($toEmail, $studentName, $orderData, 'placed');
    }

    public function sendOrderSentToCashierEmail(string $toEmail, string $studentName, array $orderData): bool
    {
        return $this->sendOrder($toEmail, $studentName, $orderData, 'cashier');
    }

    private function sendOrder(string $to, string $name, array $data, string $type): bool
    {
        $states = [
            'placed' => ['Order received', 'We received your order. You can follow its progress in your PRODAXSYS account.', 'created_at'],
            'confirmed' => ['Order confirmed', 'Your order has been confirmed. We will notify you when it is ready for pickup.', 'confirmed_at'],
            'ready' => ['Your order is ready for pickup', 'Your order is ready. Bring a valid ID and present your order QR code to staff at the pickup location.', 'ready_at'],
            'completed' => ['Order payment receipt', 'Your order is completed. Keep this payment confirmation and your official receipt for your records.', 'payment_completed_at'],
            'cancelled' => ['Order cancelled', 'Your order has been cancelled. Review the details below or contact us if you have questions.', 'cancelled_at'],
            'cashier' => ['Order sent to cashier', 'Your order has been verified and sent to the cashier. If payment is still due, proceed to the cashier. We will email your receipt after payment is recorded.', 'updated_at'],
        ];
        [$title, $intro, $dateField] = $states[$type];
        $number = $data['order_number'] ?? '#' . ($data['id'] ?? 'N/A');
        if ($type === 'completed' && !empty($data['is_update'])) {
            $title = 'Updated order payment receipt';
            $intro = 'The official receipt number for your completed order has been updated. Keep this updated confirmation for your records.';
        }
        $message = [
            'title' => $title, 'subject' => $title . ' - ' . $number . ' - PRODAXSYS', 'intro' => $intro,
            'facts' => [
                'Order number' => $number,
                'Status' => $type === 'cashier' ? 'Awaiting payment record' : ucfirst($type),
                'Date' => TransactionalEmailTemplate::date($data[$dateField] ?? ($type === 'completed' ? ($data['completed_at'] ?? $data['completion_date'] ?? null) : ($data['order_date'] ?? null))),
                'Official receipt (OR)' => $data['or_number'] ?? '',
                'Pickup location' => $data['pickup_location'] ?? '',
            ],
            'items' => $data['items'] ?? [],
            'total' => $data['total_amount'] ?? 0,
            'total_label' => $type === 'completed' ? 'Total paid' : 'Order total',
            'action' => ['label' => 'View my orders', 'url' => TransactionalEmailTemplate::appUrl('student/orders')],
        ];
        if ($type === 'cancelled' && !empty($data['cancellation_reason'])) {
            $message['sections'][] = ['title' => 'Reason for cancellation', 'lines' => [$data['cancellation_reason']]];
        }
        if ($type === 'ready') {
            $message['note'] = 'You can also find your QR code under My Orders in your PRODAXSYS account.';
            if (!empty($data['qr_expires_in_days'])) {
                $message['facts']['QR validity'] = (int) $data['qr_expires_in_days'] . ' days';
            } elseif (!empty($data['qr_expires_in_hours'])) {
                $message['facts']['QR validity'] = (int) $data['qr_expires_in_hours'] . ' hours';
            }
        }
        return $this->deliver($to, $name, $message, $type === 'ready' ? ['qr_code_image' => $data['qr_code_path'] ?? ''] : []);
    }
}
