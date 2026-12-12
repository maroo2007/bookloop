<?php
namespace App\Models;

use RuntimeException;

class Hold extends Model
{
    public const DURATION = 48 * 3600;  // BR-2
    public const MAX_RESCHEDULES = 2;   // BR-4
    public const SLOT_MINUTES = 30;

    protected static string $table = 'holds';
    protected static array $columns = ['book_id', 'buyer_id', 'seller_id', 'pickup_point_id', 'pickup_time', 'reschedule_count', 'status', 'expires_at'];

    public $bookId;
    public $buyerId;
    public $sellerId;
    public $pickupPointId;
    public $pickupTime;
    public $rescheduleCount = 0;
    public $status;
    public $createdAt;
    public $expiresAt;

    // Filled by listFor() joins
    public $bookTitle;
    public $bookAuthor;
    public $bookCourseCode;
    public $bookPrice;
    public $bookStatus;
    public $photoPath;
    public $buyerName;
    public $buyerPhone;
    public $sellerName;
    public $sellerPhone;
    public $pointName;
    public $pointDescription;
    public $saleId;
    public $salePrice;
    public $soldAt;
    public $passportNote;
    public $myStars;

    public function fill(array $row): void
    {
        parent::fill($row);
        foreach (['bookId', 'buyerId', 'sellerId', 'pickupPointId', 'rescheduleCount'] as $p) {
            if ($this->$p !== null) {
                $this->$p = (int) $this->$p;
            }
        }
    }

    /** Holds with book, people, point, sale and the viewer's own rating. */
    public static function listFor(string $where, array $params, string $order, int $viewerId): array
    {
        $sql = "SELECT h.*, b.title AS book_title, b.author AS book_author, b.course_code AS book_course_code,
                       b.price AS book_price, b.status AS book_status,
                       (SELECT p.file_path FROM book_photos p WHERE p.book_id = b.id ORDER BY p.id LIMIT 1) AS photo_path,
                       ub.name AS buyer_name, ub.phone AS buyer_phone, us.name AS seller_name, us.phone AS seller_phone,
                       pp.name AS point_name, pp.description AS point_description,
                       s.id AS sale_id, s.price AS sale_price, s.sold_at, s.passport_note,
                       (SELECT r.stars FROM ratings r WHERE r.sale_id = s.id
                           AND r.rater_role = IF(h.buyer_id = ?, 'buyer', 'seller')) AS my_stars
                  FROM holds h
                  JOIN books b ON b.id = h.book_id
                  JOIN users ub ON ub.id = h.buyer_id
                  JOIN users us ON us.id = h.seller_id
                  JOIN pickup_points pp ON pp.id = h.pickup_point_id
             LEFT JOIN sales s ON s.hold_id = h.id
                 WHERE $where
              ORDER BY $order";
        return static::many(static::query($sql, [$viewerId, ...$params])->fetchAll());
    }

    public static function findForBook(int $bookId): array
    {
        return static::many(static::query('SELECT * FROM holds WHERE book_id = ? ORDER BY id DESC', [$bookId])->fetchAll());
    }

    /** UC-22: Active holds whose 48 hours are over. */
    public static function findExpired(): array
    {
        return static::many(static::query(
            "SELECT * FROM holds WHERE status = 'Active' AND expires_at <= ?",
            [date('Y-m-d H:i:s')]
        )->fetchAll());
    }

    /**
     * UC-23: Active holds with pickup between now + 1 h 55 min and now + 2 h.
     * cron runs every 5 minutes, so each hold falls in this window once.
     */
    public static function findDueReminders(): array
    {
        $from = date('Y-m-d H:i:s', time() + 115 * 60);
        $to = date('Y-m-d H:i:s', time() + 120 * 60);
        return static::many(static::query(
            "SELECT * FROM holds WHERE status = 'Active' AND pickup_time > ? AND pickup_time <= ?",
            [$from, $to]
        )->fetchAll());
    }

    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    public function involves(int $userId): bool
    {
        return $this->buyerId === $userId || $this->sellerId === $userId;
    }

    public function reschedulesLeft(): int
    {
        return max(0, self::MAX_RESCHEDULES - (int) $this->rescheduleCount);
    }

    /** BR-4: at most 2 reschedules; BR-5: point must be active. */
    public function reschedule(string $time, ?PickupPoint $point = null): bool
    {
        if ($this->rescheduleCount >= self::MAX_RESCHEDULES || !$this->isActive()) {
            return false;
        }
        $this->pickupTime = $time;
        if ($point !== null) {
            $this->pickupPointId = $point->id;
        }
        $this->rescheduleCount++;
        $this->save();
        return true;
    }

    /** REQ-16: buyer cancels, book back to Listed. */
    public function cancel(): void
    {
        static::transaction(function () {
            $this->status = 'Cancelled';
            $this->save();
            $this->getBook()->setStatus('Listed');
        });
    }

    /** REQ-17: 48 hours passed without a confirmed sale. */
    public function expire(): void
    {
        static::transaction(function () {
            $this->status = 'Expired';
            $this->save();
            $book = $this->getBook();
            if ($book->status === 'On hold') {
                $book->setStatus('Listed');
            }
        });
    }

    /** REQ-18, REQ-20: called by Book::confirmSale inside its transaction. */
    public function complete(?string $note): Sale
    {
        if (!$this->isActive()) {
            throw new RuntimeException('This hold is not active');
        }
        $this->status = 'Completed';
        $this->save();

        $sale = new Sale();
        $sale->holdId = $this->id;
        $sale->price = $this->getBook()->price;
        $sale->passportNote = ($note !== null && trim($note) !== '') ? trim($note) : null;
        $sale->save();
        return $sale;
    }

    public function getBook(): Book
    {
        return Book::find($this->bookId);
    }

    public function getBuyer(): ?User
    {
        return User::find($this->buyerId);
    }

    public function getSeller(): ?User
    {
        return User::find($this->sellerId);
    }

    public function getPickupPoint(): ?PickupPoint
    {
        return PickupPoint::find($this->pickupPointId);
    }

    /**
     * 30-minute pickup slots from the next half hour up to $until (REQ-14).
     * Returns ['Y-m-d H:i:s' => 'Mon 14 Dec, 12:00', ...] grouped by day label.
     */
    public static function slots(?string $until = null): array
    {
        $until = $until ? strtotime($until) : time() + self::DURATION;
        $step = self::SLOT_MINUTES * 60;
        $t = (int) (ceil((time() + 60) / $step) * $step);
        $slots = [];
        for (; $t <= $until; $t += $step) {
            $slots[date('D j M', $t)][date('Y-m-d H:i:s', $t)] = date('H:i', $t);
        }
        return $slots;
    }

    /** A valid slot: on the 30-minute grid, in the future, not after $until. */
    public static function isValidSlot(string $time, string $until): bool
    {
        $ts = strtotime($time);
        return $ts !== false && $ts > time() && $ts <= strtotime($until) && ($ts % (self::SLOT_MINUTES * 60)) === 0;
    }
}
