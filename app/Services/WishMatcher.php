<?php
namespace App\Services;

use App\Models\Book;
use App\Models\Notification;
use App\Models\Wish;

/**
 * Observer for book.listed (REQ-25): tells owners of matching wishes.
 */
class WishMatcher implements Observer
{
    public function update(string $event, array $data): void
    {
        if ($event !== 'book.listed') {
            return;
        }
        /** @var Book $book */
        $book = $data['book'];
        $notified = [];
        foreach (Wish::findMatching($book) as $wish) {
            if (isset($notified[$wish->studentId])) {
                continue; // one message per student, even with two matching wishes
            }
            $notified[$wish->studentId] = true;
            Notification::make(
                $wish->studentId,
                "A book matching your wish is listed: {$book->title} ({$book->courseCode})",
                'Your wished book is on BookLoop',
                '/books/' . $book->id
            )->send();
        }
    }
}
