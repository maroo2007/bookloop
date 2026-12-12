<?php
namespace App\Models;

use App\Core\View;
use App\Services\MailService;

class Notification extends Model
{
    protected static string $table = 'notifications';
    protected static array $columns = ['user_id', 'message', 'is_read'];

    public $userId;
    public $message;
    public $isRead = 0;
    public $createdAt;

    /** Not stored: email subject and link for this send. */
    public string $subject = 'BookLoop notification';
    public string $link = '/notifications';

    public static function make(int $userId, string $message, string $subject, string $link): Notification
    {
        $n = new Notification();
        $n->userId = $userId;
        $n->message = mb_substr($message, 0, 255);
        $n->isRead = 0;
        $n->subject = $subject;
        $n->link = $link;
        return $n;
    }

    /**
     * UC-24: save the unread bell entry first, then email.
     * If the email fails the bell entry stays.
     */
    public function send(): void
    {
        $this->save();
        $user = User::find((int) $this->userId);
        if ($user === null || str_ends_with((string) $user->email, '@invalid')) {
            return;
        }
        try {
            $body = (new View())->capture('emails/notification', [
                'name' => $user->name,
                'message' => $this->message,
                'link' => url($this->link),
            ]);
            (new MailService())->sendEmail($user->email, $this->subject, $body);
        } catch (\Throwable $e) {
            error_log('BookLoop email failed: ' . $e->getMessage());
        }
    }

    public function markRead(): void
    {
        $this->isRead = 1;
        static::query('UPDATE notifications SET is_read = 1 WHERE id = ?', [$this->id]);
    }

    public function isRead(): bool
    {
        return (bool) $this->isRead;
    }

    /** Where this notification points to, worked out from its text (the table has no link column). */
    public function targetUrl(): string
    {
        if (preg_match('/matching your wish is listed: .* \(([A-Z0-9]+)\)$/u', $this->message, $m)) {
            return '/search?q=' . rawurlencode($m[1]);
        }
        if (preg_match('/\b(held|Pickup|pickup|hold)\b/', $this->message)) {
            return '/my/holds';
        }
        return '/notifications';
    }

    public static function forUser(int $userId, int $limit = 0): array
    {
        $sql = 'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        return static::many(static::query($sql, [$userId])->fetchAll());
    }

    public static function sentRecently(int $userId, string $message, int $minutes): bool
    {
        return (int) static::query(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND message = ? AND created_at >= ?',
            [$userId, mb_substr($message, 0, 255), date('Y-m-d H:i:s', time() - $minutes * 60)]
        )->fetchColumn() > 0;
    }

    public static function countUnread(int $userId): int
    {
        return (int) static::query('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId])->fetchColumn();
    }

    /** Mark all (or only the given ids) of a user's notifications as read. */
    public static function markAllRead(int $userId, array $ids = []): void
    {
        if ($ids) {
            $ids = array_map('intval', $ids);
            static::query(
                'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
                [$userId, ...$ids]
            );
            return;
        }
        static::query('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
    }
}
