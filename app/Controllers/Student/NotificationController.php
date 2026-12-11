<?php

namespace App\Controllers\Student;

/** Compatibility pages for the student notification center. Routes require studentAuth. */
class NotificationController extends \App\Controllers\NotificationController
{
    public function index()
    {
        $id = session()->get('student_id');
        if (!$id) return redirect()->to('/login');
        $type = (string) ($this->request->getGet('type') ?? '');
        $unread = $this->request->getGet('unread') === '1';
        $stats = $this->notificationModel->getNotificationStats($id);
        return view('student/notifications/index', [
            'page_title' => 'Notifications', 'current_type' => $type, 'unread_only' => $unread,
            'notifications' => $this->notificationModel->getUserNotifications($id, ['type' => $type, 'unread_only' => $unread, 'limit' => 20]),
            'stats' => [
                'total_notifications' => $stats['total'], 'unread_count' => $stats['unread'],
                'stock_alerts' => $stats['by_type']['stock_alert'] ?? 0,
                'wishlist_notifications' => $stats['by_type']['pre_order'] ?? 0,
                'promotions' => $stats['by_type']['promotion'] ?? 0,
            ],
        ]);
    }

    public function getNotifications() { return $this->getUserNotifications(); }

    public function preferences()
    {
        $id = session()->get('student_id');
        if (!$id) return redirect()->to('/login');
        return view('student/notifications/preferences', [
            'page_title' => 'Notification Preferences',
            'preferences' => $this->preferencesModel->getUserPreferences($id),
            'summary' => $this->preferencesModel->getPreferencesSummary($id),
        ]);
    }

    private function input(): array
    {
        return str_contains($this->request->getHeaderLine('Content-Type'), 'application/json')
            ? ($this->request->getJSON(true) ?? []) : $this->request->getPost();
    }

    public function markAsRead($notificationId = null)
    {
        $id = session()->get('student_id');
        if (!$id) return $this->response->setStatusCode(401)->setJSON(['success' => false]);
        $notificationId = $notificationId ?? $this->input()['notification_id'] ?? null;
        $row = $notificationId ? $this->notificationModel->where('student_id', $id)->find($notificationId) : null;
        if (!$row) return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Notification not found']);
        $ok = $this->notificationModel->markAsRead($notificationId, $id);
        return $this->response->setJSON(['success' => $ok, 'message' => $ok ? 'Notification read' : 'Could not update notification']);
    }

    public function deleteNotification()
    {
        $id = session()->get('student_id');
        if (!$id) return $this->response->setStatusCode(401)->setJSON(['success' => false]);
        $notificationId = $this->input()['notification_id'] ?? null;
        $row = $notificationId ? $this->notificationModel->where('student_id', $id)->find($notificationId) : null;
        if (!$row) return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Notification not found']);
        $ok = $this->notificationModel->where('student_id', $id)->delete($notificationId);
        return $this->response->setJSON(['success' => $ok, 'message' => $ok ? 'Notification deleted' : 'Could not delete notification']);
    }

    public function updatePreferences()
    {
        $id = session()->get('student_id');
        if (!$id) return $this->response->setStatusCode(401)->setJSON(['success' => false]);
        $input = $this->input();
        $values = [];
        foreach (['stock_alerts', 'order_updates', 'system_notifications', 'promotions', 'wishlist_notifications', 'email_notifications', 'push_notifications'] as $key) {
            $values[$key] = filter_var($input[$key] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        return $this->response->setJSON($this->preferencesModel->updatePreferences($id, $values));
    }

    public function toggleType()
    {
        $id = session()->get('student_id');
        if (!$id) return $this->response->setStatusCode(401)->setJSON(['success' => false]);
        $type = $this->input()['type'] ?? '';
        $types = ['stock_alerts' => 'stock_alert', 'order_updates' => 'order_update', 'system_notifications' => 'system', 'promotions' => 'promotion', 'wishlist_notifications' => 'wishlist', 'email_notifications' => 'email', 'push_notifications' => 'push'];
        if (!isset($types[$type])) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Invalid preference']);
        }
        return $this->response->setJSON($this->preferencesModel->toggleNotificationType($id, $types[$type]));
    }

    public function resetPreferences()
    {
        $id = session()->get('student_id');
        if (!$id) return $this->response->setStatusCode(401)->setJSON(['success' => false]);
        return $this->response->setJSON($this->preferencesModel->resetToDefault($id));
    }
}
