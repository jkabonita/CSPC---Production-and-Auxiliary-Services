<?php

namespace App\Services;

use App\Models\VehiclePassModel;
use RuntimeException;

/** Validate the complete replacement before changing any application references. */
class VehiclePassResubmission
{
    public function __construct(
        private VehiclePassModel $model,
        private VehiclePassDocumentStorage $storage,
        private string $directory = WRITEPATH . 'uploads/vehicle_pass_documents/'
    ) {}

    public static function requiredDocuments(array $application): array
    {
        $selected = json_decode(($application['reupload_required_documents'] ?? '') ?: '[]', true);
        if (json_last_error() !== JSON_ERROR_NONE) throw new RuntimeException('Invalid document resubmission request.');
        // Legacy requests did not select individual documents.
        if (!$selected) return VehiclePassDocumentStorage::FIELDS;
        if (!is_array($selected) || array_filter($selected, static fn($field) => !is_string($field))) {
            throw new RuntimeException('Invalid document resubmission request.');
        }
        $selected = array_values(array_unique($selected));
        if (array_diff($selected, VehiclePassDocumentStorage::FIELDS)) throw new RuntimeException('Invalid document resubmission request.');
        return $selected;
    }

    public function submit(array $application, array $input, array $files): array
    {
        $required = self::requiredDocuments($application);
        $errors = [];
        foreach ($required as $field) {
            $file = $files[$field] ?? null;
            $limit = $field === 'student_id_scan' ? 3 : 5;
            $extensions = $field === 'student_id_scan' ? ['jpg', 'jpeg', 'png'] : ['jpg', 'jpeg', 'png', 'pdf'];
            if (!$file instanceof \CodeIgniter\HTTP\Files\UploadedFile || !$file->isValid() || $file->hasMoved()) {
                $errors[$field] = 'Please replace every requested document before resubmitting.';
            } elseif ($file->getSize() <= 0 || $file->getSize() > $limit * 1024 * 1024) {
                $errors[$field] = 'Choose a document no larger than ' . $limit . ' MB.';
            } elseif (!in_array(strtolower($file->getClientExtension()), $extensions, true)
                || !in_array($file->getMimeType(), $field === 'student_id_scan' ? ['image/jpeg', 'image/png'] : ['image/jpeg', 'image/png', 'application/pdf'], true)) {
                $errors[$field] = 'Choose an accepted JPG, PNG' . ($field === 'student_id_scan' ? ' image.' : ' image or PDF.');
            }
        }

        $rules = [];
        if (in_array('id_document', $required, true)) {
            $rules += [
                'applicant_name' => 'required|min_length[2]|max_length[255]',
                'applicant_dob' => 'required|valid_date[Y-m-d]',
                'id_expiry' => 'required|valid_date[Y-m-d]',
                'license_number' => 'required|min_length[5]|max_length[50]',
                'address' => 'required|min_length[10]|max_length[500]',
            ];
        }
        if (in_array('cr_document', $required, true) || in_array('or_document', $required, true)) {
            $rules += [
                'plate_number' => 'required|min_length[6]|max_length[15]|alpha_numeric_space',
                'vehicle_year' => 'required|integer|greater_than_equal_to[1900]|less_than_equal_to[' . (date('Y') + 1) . ']',
                'vehicle_make' => 'required|min_length[2]|max_length[50]',
                'vehicle_model' => 'required|min_length[2]|max_length[50]',
                'vehicle_color' => 'required|min_length[3]|max_length[30]',
                'vehicle_type' => 'required|in_list[motorcycle,4_wheel]',
            ];
        }
        $updates = [];
        foreach ($rules as $field => $_) {
            // The application carries existing details when a client only sends files.
            $value = $input[$field] ?? $application[$field] ?? '';
            if (!is_string($value) && !is_int($value)) {
                $errors[$field] = 'Please enter a valid value for ' . str_replace('_', ' ', $field) . '.';
                $value = '';
            }
            $updates[$field] = trim((string) $value);
        }
        $validator = \Config\Services::validation(null, false);
        $validator->setRules($rules);
        if ($rules && !$validator->run($updates)) $errors += $validator->getErrors();
        if (isset($updates['id_expiry']) && !isset($errors['id_expiry']) && $updates['id_expiry'] < date('Y-m-d')) $errors['id_expiry'] = 'Your driver’s license has expired. Enter a valid expiration date.';
        if (isset($updates['applicant_dob']) && !isset($errors['applicant_dob']) && $updates['applicant_dob'] >= date('Y-m-d')) $errors['applicant_dob'] = 'Enter a date of birth in the past.';
        if (isset($updates['plate_number']) && !isset($errors['plate_number'])) {
            $updates['plate_number'] = strtoupper($updates['plate_number']);
            if ($this->model->where('plate_number', $updates['plate_number'])->where('id !=', $application['id'])->first()) {
                $errors['plate_number'] = 'This plate number is already registered on another application.';
            }
        }
        if ($errors) return ['success' => false, 'message' => 'Please review the documents and details below.', 'errors' => $errors];
        if (isset($updates['license_number'])) $updates['license_number'] = strtoupper($updates['license_number']);

        $saved = [];
        try {
            if (!is_dir($this->directory) && !mkdir($this->directory, 0755, true) && !is_dir($this->directory)) throw new RuntimeException('Upload directory is unavailable.');
            foreach ($required as $field) {
                $file = $files[$field];
                $filename = $field . '_' . (int) $application['id'] . '_reupload_' . bin2hex(random_bytes(12)) . '.' . strtolower($file->getClientExtension());
                $file->move($this->directory, $filename);
                $saved[] = $filename;
                $this->storage->store($filename);
                $updates[$field] = $filename;
            }
            $updates += [
                'requires_resubmission' => 0, 'reupload_required_documents' => null, 'reupload_reason' => null,
                'status' => 'pending', 'approval_stage' => 'pending', 'remarks' => null,
            ];
            if (!$this->model->update($application['id'], $updates)) throw new RuntimeException('Application resubmission could not be saved.');
        } catch (\Throwable $error) {
            foreach ($saved as $filename) {
                try { $this->storage->discard($filename); } catch (\Throwable $cleanupError) { log_message('error', '[REUPLOAD] Replacement cleanup failed: {error}', ['error' => $cleanupError->getMessage()]); }
            }
            throw $error;
        }
        return ['success' => true, 'message' => 'Documents resubmitted. Your application is pending GSU review.', 'status_changed' => true];
    }
}
