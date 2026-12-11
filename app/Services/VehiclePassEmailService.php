<?php

namespace App\Services;

/** Vehicle-pass status, document requests, sticker updates and payment receipts. */
class VehiclePassEmailService extends TransactionalEmailService
{
    public function sendVehiclePassApprovedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        return $this->sendPass($toEmail, $studentName, $applicationData, 'approved');
    }

    public function sendVehiclePassRejectedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        return $this->sendPass($toEmail, $studentName, $applicationData, !empty($applicationData['requires_resubmission']) ? 'resubmission' : 'rejected');
    }

    public function sendVehiclePassUnderReviewEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        return $this->sendPass($toEmail, $studentName, $applicationData, 'under_review');
    }

    public function sendStickerAssignedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        return $this->sendPass($toEmail, $studentName, $applicationData, 'assigned');
    }

    public function sendVehiclePassFullyApprovedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        return $this->sendPass($toEmail, $studentName, $applicationData, 'fully_approved');
    }

    public function sendVehiclePassResubmissionEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        return $this->sendPass($toEmail, $studentName, $applicationData, 'resubmission');
    }

    public function sendEditConsentRequestEmail(string $toEmail, string $studentName, array $applicationData, string $requesterName, string $requesterType, string $reason = ''): bool
    {
        $applicationData['requester_name'] = $requesterName;
        $applicationData['requester_type'] = $requesterType;
        $applicationData['request_reason'] = $reason;
        return $this->sendPass($toEmail, $studentName, $applicationData, 'consent');
    }

    public function sendStickerUpdateNotification(string $toEmail, array $emailData): bool
    {
        return $this->sendPass($toEmail, $emailData['student_name'] ?? 'Student', $emailData, 'updated');
    }

    public function sendStickerRenewalNotification(string $toEmail, string $studentName, array $applicationData): bool
    {
        return $this->sendPass($toEmail, $studentName, $applicationData, 'renewed');
    }

    public function sendPaymentCompletedEmail(string $toEmail, string $studentName, array $applicationData): bool
    {
        return $this->sendPass($toEmail, $studentName, $applicationData, 'payment');
    }

    private function sendPass(string $to, string $name, array $data, string $type): bool
    {
        $states = [
            'approved' => ['Vehicle pass approved', 'Your application has been approved for payment. View your payment details and QR code in PRODAXSYS, then present them to the GSU Office.', 'approved_at'],
            'rejected' => ['Vehicle pass application update', 'Your application could not be approved. Review the reason below and contact the GSU Office if you need help.', 'reviewed_at'],
            'under_review' => ['Vehicle pass under review', 'The GSU Office is reviewing your application. We will notify you when its status changes.', 'reviewed_at'],
            'assigned' => ['Vehicle pass sticker assigned', 'A sticker has been assigned to your vehicle pass. Upload a clear photo of the sticker placement to complete GSU verification.', 'sticker_assigned_at'],
            'fully_approved' => ['Vehicle pass fully approved', 'Your sticker placement has been verified and your vehicle pass is now active. Keep the sticker visible and follow campus traffic rules.', 'sticker_placement_verified_at'],
            'resubmission' => ['Document resubmission requested', 'The GSU Office needs updated documents for your application. Review the requested documents and reason below.', 'reviewed_at'],
            'consent' => ['Vehicle pass edit consent request', 'A staff member has requested permission to update your vehicle pass. Review the request and approve or deny it in your PRODAXSYS account.', ''],
            'updated' => ['Vehicle pass sticker updated', 'The sticker number associated with your application has been updated. Review the details in your account.', ''],
            'renewed' => ['Vehicle pass renewed', 'Your vehicle pass validity has been renewed. Keep this confirmation for your records.', 'renewed_at'],
            'payment' => ['Vehicle pass payment receipt', 'Your vehicle pass payment has been recorded. Keep this confirmation and your official receipt for your records.', 'payment_completed_at'],
        ];
        [$title, $intro, $dateField] = $states[$type];
        if ($type === 'resubmission' && !empty($data['is_updated_request'])) {
            $title = 'Updated document resubmission request';
        }
        if ($type === 'payment' && !empty($data['is_update'])) {
            $title = 'Updated vehicle pass payment receipt';
            $intro = 'The official receipt number for your vehicle pass payment has been updated. Keep this updated confirmation for your records.';
        }
        $number = $data['application_number'] ?? 'VP-' . ($data['id'] ?? 'N/A');
        $vehicle = trim(($data['vehicle_make'] ?? '') . ' ' . ($data['vehicle_model'] ?? ''));
        $message = [
            'title' => $title, 'subject' => $title . ' - ' . $number . ' - PRODAXSYS', 'intro' => $intro,
            'facts' => [
                'Application number' => $number,
                'Vehicle' => $vehicle !== '' ? $vehicle : ($data['vehicle_type'] ?? ''),
                'Plate number' => $data['plate_number'] ?? '',
                'Sticker number' => $data['sticker_number'] ?? '',
                'Official receipt (OR)' => $data['or_number'] ?? '',
                'Date' => TransactionalEmailTemplate::date($data[$dateField] ?? $data['application_date'] ?? null),
                'Valid from' => TransactionalEmailTemplate::date($data['valid_from'] ?? null),
                'Valid until' => TransactionalEmailTemplate::date($data['valid_until'] ?? $data['sticker_valid_until'] ?? null),
            ],
            'action' => ['label' => 'View vehicle pass', 'url' => TransactionalEmailTemplate::appUrl('student/vehicle-pass')],
        ];
        if (in_array($type, ['approved', 'payment'], true) && isset($data['price'])) {
            $message['total'] = $data['price'];
            $message['total_label'] = $type === 'payment' ? 'Amount paid' : 'Amount due';
        }
        $reason = $data['reupload_reason'] ?? $data['rejection_reason'] ?? $data['remarks'] ?? '';
        if (in_array($type, ['rejected', 'resubmission'], true) && $reason !== '') {
            $message['sections'][] = ['title' => 'Review notes', 'lines' => [$reason]];
        }
        if ($type === 'resubmission') {
            $docs = $data['reupload_required_documents'] ?? [];
            if (is_string($docs)) {
                $docs = json_decode($docs, true);
            }
            $labels = [
                'or_document' => 'Official Receipt (OR)', 'cr_document' => 'Certificate of Registration (CR)',
                'id_document' => 'Valid ID', 'student_id_scan' => 'Student ID Scan',
                'sticker_placement_proof' => 'Sticker Placement Proof',
            ];
            $lines = [];
            foreach (is_array($docs) ? $docs : [] as $doc) {
                if (is_string($doc)) {
                    $lines[] = $labels[$doc] ?? ucfirst(str_replace('_', ' ', $doc));
                }
            }
            $message['sections'][] = ['title' => 'Documents to resubmit', 'lines' => $lines ?: ['Check the requested documents in your application.']];
            $message['sections'][] = ['title' => 'Next step', 'lines' => ['Open Vehicle Pass in PRODAXSYS, select your application, and choose Resubmit Documents. Upload the requested documents and submit them for review.']];
        }
        if ($type === 'assigned') {
            $message['sections'][] = ['title' => 'Complete your verification', 'lines' => ['Place the sticker on your vehicle and take a clear photo. Open Vehicle Pass, select Upload Sticker Proof, and submit the photo for GSU review.']];
        }
        if ($type === 'payment') {
            $message['sections'][] = ['title' => 'Next steps', 'lines' => ['Wait for the sticker assignment notification, collect your sticker from the GSU Office, then upload placement proof through Vehicle Pass for verification.']];
        }
        if ($type === 'consent') {
            $message['facts']['Requested by'] = $data['requester_name'];
            $message['facts']['Staff role'] = $data['requester_type'];
            if ($data['request_reason'] !== '') {
                $message['sections'][] = ['title' => 'Reason for request', 'lines' => [$data['request_reason']]];
            }
            $message['note'] = 'Approve or deny this request only from your PRODAXSYS account.';
        }
        if ($type === 'updated') {
            $message['facts']['Previous sticker'] = $data['old_sticker'] ?? '';
            $message['facts']['New sticker'] = $data['new_sticker'] ?? '';
        }
        if ($type === 'renewed' && !empty($data['renewal_notes'])) {
            $message['sections'][] = ['title' => 'Renewal notes', 'lines' => [$data['renewal_notes']]];
        }
        $images = [];
        if ($type === 'approved' && !empty($data['qr_code'])) {
            $images['vehicle_pass_qr'] = WRITEPATH . $data['qr_code'];
        }
        return $this->deliver($to, $name, $message, $images);
    }
}
