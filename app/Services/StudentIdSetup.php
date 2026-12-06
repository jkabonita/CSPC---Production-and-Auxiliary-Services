<?php

namespace App\Services;

/** An office deferral completes onboarding, but never supplies or verifies an ID. */
final class StudentIdSetup
{
    public static function status(array $auth, ?array $profile): array
    {
        $email = strtolower(trim($auth['email'] ?? ''));
        $isStudent = str_ends_with($email, '@my.cspc.edu.ph');
        $hasId = !empty($profile['student_id_number']);
        $officePending = $isStudent && !$hasId && !empty($profile['student_id_office_pending_at']);
        $required = [];
        if (empty($auth['password'])) $required[] = 'password';
        if ($isStudent && !$hasId && !$officePending) $required[] = 'student_id';
        return [
            'success' => true,
            'setup_required' => $required,
            'student_status' => [
                'has_password' => !empty($auth['password']),
                'has_student_id' => $hasId,
                'student_id_office_pending' => $officePending,
                'student_id_status' => $hasId ? 'submitted' : ($officePending ? 'office_pending' : 'missing'),
                'is_student_email' => $isStudent,
                'user_type' => $isStudent ? 'student' : (str_ends_with($email, '@cspc.edu.ph') ? 'employee' : 'visitor'),
                'profile_complete' => empty($required) && (!$isStudent || $hasId),
            ],
        ];
    }
}
