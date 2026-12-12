<?php
namespace App\Controllers;

use App\Models\Notification;

class NotificationController extends Controller
{
    /** P15. Opening the page marks everything as read (REQ-29). */
    public function index(): void
    {
        $student = $this->student();
        $notifications = $student->getNotifications();
        Notification::markAllRead($student->id);
        $this->render('notifications/index', [
            'title' => 'Notifications',
            'notifications' => $notifications,
        ]);
    }

    /**
     * POST /notifications/read. With ids[] (the bell dropdown) only those are marked;
     * without, all of them. Answers JSON to fetch() and redirects otherwise.
     */
    public function markAllRead(): void
    {
        $student = $this->student();
        Notification::markAllRead($student->id, (array) ($_POST['ids'] ?? []));
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            header('Content-Type: application/json');
            echo json_encode(['unread' => $student->countUnreadNotifications()]);
            return;
        }
        $this->session->flash('success', 'All notifications marked as read.');
        $this->redirect('/notifications');
    }
}
