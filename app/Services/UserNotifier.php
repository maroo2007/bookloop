<?php
namespace App\Services;

use App\Core\View;
use App\Models\Book;
use App\Models\Hold;
use App\Models\Notification;
use App\Models\PickupPoint;
use App\Models\User;

/**
 * Observer for hold and pickup events (Section 11): bell entry + email.
 */
class UserNotifier implements Observer
{
    public function update(string $event, array $data): void
    {
        if (!str_starts_with($event, 'hold.') && $event !== 'pickup.reminder') {
            return;
        }
        /** @var Hold $hold */
        $hold = $data['hold'];
        /** @var Book $book */
        $book = $data['book'] ?? $hold->getBook();
        $point = $data['point'] ?? $hold->getPickupPoint();
        $title = $book->title;
        $when = fmt_date($hold->pickupTime);
        $where = $point instanceof PickupPoint ? $point->name : '';

        switch ($event) {
            case 'hold.created':
                $buyer = $data['buyer'] ?? $hold->getBuyer();
                Notification::make($hold->sellerId, "{$buyer->name} held {$title}. Pickup: {$where}, {$when}", 'Your book was held', '/my/holds')->send();
                break;

            case 'hold.rescheduled':
                /** @var User $by */
                $by = $data['by'];
                $message = "Pickup for {$title} moved to {$when} at {$where}";
                $other = $by->id === $hold->buyerId ? $hold->sellerId : $hold->buyerId;
                Notification::make($other, $message, 'Pickup time changed', '/my/holds')->send();
                if ($by->id === $hold->sellerId) {
                    // REQ-27: the seller always gets an email, even when they moved it themselves.
                    $this->emailOnly($by, 'Pickup time changed', $message);
                }
                break;

            case 'hold.cancelled':
                $buyer = $data['buyer'] ?? $hold->getBuyer();
                Notification::make($hold->sellerId, "{$buyer->name} cancelled the hold on {$title}", 'Hold cancelled', '/my/listings')->send();
                break;

            case 'hold.expired':
                $message = "The hold on {$title} expired. The book is Listed again";
                Notification::make($hold->buyerId, $message, 'Hold expired', '/books/' . $book->id)->send();
                Notification::make($hold->sellerId, $message, 'Hold expired', '/my/listings')->send();
                break;

            case 'pickup.reminder':
                $message = "Reminder: pickup for {$title} at {$when}, {$where}";
                foreach ([$hold->buyerId, $hold->sellerId] as $userId) {
                    // Each person gets this reminder once, even if cron runs twice in a row.
                    if (!Notification::sentRecently($userId, $message, 180)) {
                        Notification::make($userId, $message, 'Pickup in 2 hours', '/my/holds')->send();
                    }
                }
                break;
        }
    }

    private function emailOnly(User $user, string $subject, string $message): void
    {
        try {
            $body = (new View())->capture('emails/notification', [
                'name' => $user->name,
                'message' => $message,
                'link' => url('/my/holds'),
            ]);
            (new MailService())->sendEmail($user->email, $subject, $body);
        } catch (\Throwable $e) {
            error_log('BookLoop email failed: ' . $e->getMessage());
        }
    }
}
