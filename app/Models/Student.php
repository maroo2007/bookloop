<?php
namespace App\Models;

class Student extends User
{
    public const MAX_ACTIVE_HOLDS = 3; // BR-1

    public static function register(string $name, string $email, string $phone, string $pw): Student
    {
        $student = new Student();
        $student->name = $name;
        $student->email = mb_strtolower(trim($email));
        $student->phone = $phone;
        $student->passwordHash = password_hash($pw, PASSWORD_DEFAULT);
        $student->role = 'student';
        $student->isBlocked = 0;
        $student->save();
        return $student;
    }

    // Listings (UC-6) ---------------------------------------------------

    /**
     * @param array $details title, author, edition, courseCode, condition, price
     * @param array $photos  validated uploads: [['tmp' => path, 'mime' => type], ...]
     */
    public function listBook(array $details, array $photos): Book
    {
        return static::transaction(function () use ($details, $photos) {
            $book = new Book();
            $book->ownerId = $this->id;
            $book->applyDetails($details);
            $book->status = 'Listed';
            $book->save();
            foreach ($photos as $photo) {
                BookPhoto::store($book->id, $photo['tmp'], $photo['mime']);
            }
            return $book;
        });
    }

    /** REQ-23: the buyer relists the same books row, so its passport is kept. */
    public function relistBook(Book $book, array $details, array $photos): Book
    {
        return static::transaction(function () use ($book, $details, $photos) {
            $book->ownerId = $this->id;
            $book->condition = $details['condition'];
            $book->price = $details['price'];
            if (array_key_exists('edition', $details)) {
                $book->edition = $details['edition'];
            }
            $book->deletePhotos();
            $book->save();
            $book->setStatus('Listed');
            foreach ($photos as $photo) {
                BookPhoto::store($book->id, $photo['tmp'], $photo['mime']);
            }
            return $book;
        });
    }

    /** $details may also hold 'photos' (new uploads) and 'removePhotoIds'. */
    public function editListing(Book $book, array $details): void
    {
        static::transaction(function () use ($book, $details) {
            $book->applyDetails($details);
            $book->save();
            foreach ($details['removePhotoIds'] ?? [] as $photoId) {
                $photo = BookPhoto::find((int) $photoId);
                if ($photo && $photo->bookId === $book->id) {
                    $photo->deleteWithFile();
                }
            }
            foreach ($details['photos'] ?? [] as $photo) {
                BookPhoto::store($book->id, $photo['tmp'], $photo['mime']);
            }
        });
    }

    /** REQ-7: delete if never held, otherwise mark Removed. */
    public function deleteListing(Book $book): void
    {
        if ($book->hasEverBeenHeld()) {
            $book->setStatus('Removed');
            return;
        }
        $book->deletePhotos();
        $book->delete();
    }

    /** @return Book[] */
    public function getListings(?string $status = null): array
    {
        return Book::ownedBy($this->id, $status);
    }

    // Holds (UC-7, UC-9) -------------------------------------------------

    public function holdBook(Book $book, PickupPoint $point, string $time): Hold
    {
        return $book->placeHold($this, $point, $time);
    }

    public function countActiveHolds(): int
    {
        return (int) static::query(
            "SELECT COUNT(*) FROM holds WHERE buyer_id = ? AND status = 'Active'",
            [$this->id]
        )->fetchColumn();
    }

    public function reschedulePickup(Hold $hold, string $time, ?PickupPoint $point = null): bool
    {
        return $hold->reschedule($time, $point);
    }

    public function cancelHold(Hold $hold): void
    {
        $hold->cancel();
    }

    // Sales (UC-10, UC-11) -----------------------------------------------

    public function confirmSale(Book $book, ?string $note): Sale
    {
        return $book->confirmSale($note);
    }

    // Wishes (UC-12) -----------------------------------------------------

    public function postWish(?string $title, ?string $courseCode): Wish
    {
        $wish = new Wish();
        $wish->studentId = $this->id;
        $wish->title = $title !== '' ? $title : null;
        $wish->courseCode = $courseCode !== '' && $courseCode !== null ? Book::normalizeCourseCode($courseCode) : null;
        $wish->save();
        return $wish;
    }

    public function deleteWish(Wish $wish): void
    {
        $wish->delete();
    }

    /** @return Wish[] */
    public function getWishes(): array
    {
        return Wish::forStudent($this->id);
    }

    // Ratings (UC-13) ----------------------------------------------------

    public function rate(Sale $sale, int $stars): Rating
    {
        $hold = $sale->getHold();
        $rating = new Rating();
        $rating->saleId = $sale->id;
        $rating->raterRole = $hold->buyerId === $this->id ? 'buyer' : 'seller';
        $rating->stars = $stars;
        $rating->save();
        return $rating;
    }

    // Lists for P10 (UC-14) ----------------------------------------------

    /** Active holds where I am the buyer or the seller. */
    public function getHolds(): array
    {
        return Hold::listFor('(h.buyer_id = ? OR h.seller_id = ?) AND h.status = \'Active\'', [$this->id, $this->id], 'h.expires_at ASC', $this->id);
    }

    /** Books I bought (completed holds as buyer). */
    public function getOrders(): array
    {
        return Hold::listFor('h.buyer_id = ? AND h.status = \'Completed\'', [$this->id], 's.sold_at DESC', $this->id);
    }

    /** Books I sold. */
    public function getSales(): array
    {
        return Hold::listFor('h.seller_id = ? AND h.status = \'Completed\'', [$this->id], 's.sold_at DESC', $this->id);
    }

    /** Books from my completed holds as buyer, still Sold and not owned by me yet (REQ-23). */
    public function getBoughtBooks(): array
    {
        $rows = static::query(
            "SELECT DISTINCT b.* FROM books b
               JOIN holds h ON h.book_id = b.id
              WHERE h.buyer_id = ? AND h.status = 'Completed'
                AND b.status = 'Sold' AND b.owner_id <> ?
                AND h.id = (SELECT MAX(h2.id) FROM holds h2 WHERE h2.book_id = b.id AND h2.status = 'Completed')
              ORDER BY b.title",
            [$this->id, $this->id]
        )->fetchAll();
        return Book::fromRows($rows);
    }

    public function getAverageRating(): float
    {
        return (float) ($this->ratingSummary()['avg'] ?? 0);
    }
}
