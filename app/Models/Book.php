<?php
namespace App\Models;

use App\Services\PdfService;
use RuntimeException;

class Book extends Model
{
    public const CONDITIONS = ['New', 'Good', 'Fair', 'Poor'];
    public const STATUSES = ['Listed', 'On hold', 'Sold', 'Removed'];
    public const CONDITION_FACTOR = ['New' => 1.0, 'Good' => 0.8, 'Fair' => 0.6, 'Poor' => 0.4];
    public const PER_PAGE = 12;
    public const MAX_PRICE = 2000;

    protected static string $table = 'books';
    protected static array $columns = ['owner_id', 'title', 'author', 'edition', 'course_code', 'book_condition', 'price', 'status'];
    protected static array $map = ['book_condition' => 'condition'];

    public $ownerId;
    public $title;
    public $author;
    public $edition;
    public $courseCode;
    public $condition;
    public $price;
    public $status;
    public $createdAt;

    // Filled by list queries (joins), not columns of books.
    public $ownerName;
    public $photoPath;
    public $ownerRating;
    public $ownerRatingCount = 0;
    public $holdExpiresAt;

    private ?array $photos = null;

    public static function fromRows(array $rows): array
    {
        return static::many($rows);
    }

    public function fill(array $row): void
    {
        parent::fill($row);
        $this->ownerId = $this->ownerId !== null ? (int) $this->ownerId : null;
    }

    public static function normalizeCourseCode(string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', $code));
    }

    public function applyDetails(array $d): void
    {
        foreach (['title', 'author', 'courseCode', 'condition', 'price'] as $key) {
            if (array_key_exists($key, $d)) {
                $this->$key = $d[$key];
            }
        }
        if (array_key_exists('edition', $d)) {
            $this->edition = ($d['edition'] ?? '') !== '' ? $d['edition'] : null;
        }
        if ($this->courseCode !== null) {
            $this->courseCode = self::normalizeCourseCode($this->courseCode);
        }
    }

    // Columns shared by every card query: seller name, first photo, seller rating.
    private const CARD_SELECT = "b.*, u.name AS owner_name,
        (SELECT p.file_path FROM book_photos p WHERE p.book_id = b.id ORDER BY p.id LIMIT 1) AS photo_path,
        (SELECT AVG(r.stars) FROM ratings r JOIN sales s ON s.id = r.sale_id JOIN holds h ON h.id = s.hold_id
          WHERE (r.rater_role = 'buyer' AND h.seller_id = b.owner_id) OR (r.rater_role = 'seller' AND h.buyer_id = b.owner_id)) AS owner_rating,
        (SELECT COUNT(*) FROM ratings r JOIN sales s ON s.id = r.sale_id JOIN holds h ON h.id = s.hold_id
          WHERE (r.rater_role = 'buyer' AND h.seller_id = b.owner_id) OR (r.rater_role = 'seller' AND h.buyer_id = b.owner_id)) AS owner_rating_count,
        (SELECT h.expires_at FROM holds h WHERE h.book_id = b.id AND h.status = 'Active' LIMIT 1) AS hold_expires_at";

    /**
     * REQ-10, REQ-11. Listed books matching title, author or course code.
     * filters: conditions (array), min, max, page. Returns Book[]; total in $total.
     */
    public static function search(string $text, array $filters = [], ?int &$total = null): array
    {
        [$where, $params] = self::searchWhere($text, $filters);
        $total = (int) static::query("SELECT COUNT(*) FROM books b WHERE $where", $params)->fetchColumn();

        $page = max(1, (int) ($filters['page'] ?? 1));
        $offset = ($page - 1) * self::PER_PAGE;
        $rows = static::query(
            'SELECT ' . self::CARD_SELECT . " FROM books b JOIN users u ON u.id = b.owner_id
              WHERE $where ORDER BY b.created_at DESC, b.id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset",
            $params
        )->fetchAll();
        return static::many($rows);
    }

    private static function searchWhere(string $text, array $filters): array
    {
        $where = ["b.status = 'Listed'"];
        $params = [];
        $text = trim($text);
        if ($text !== '') {
            $code = self::normalizeCourseCode($text);
            $words = array_filter(preg_split('/[^\p{L}\p{N}]+/u', $text), fn($w) => mb_strlen($w) >= 3);
            $parts = ['b.course_code LIKE ?', 'b.title LIKE ?', 'b.author LIKE ?'];
            $params[] = $code . '%';
            $params[] = '%' . $text . '%';
            $params[] = '%' . $text . '%';
            if ($words) {
                $parts[] = 'MATCH(b.title, b.author) AGAINST (? IN BOOLEAN MODE)';
                $params[] = implode(' ', array_map(fn($w) => '+' . $w . '*', $words));
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        $conditions = array_values(array_intersect($filters['conditions'] ?? [], self::CONDITIONS));
        if ($conditions) {
            $where[] = 'b.book_condition IN (' . implode(',', array_fill(0, count($conditions), '?')) . ')';
            array_push($params, ...$conditions);
        }
        if (isset($filters['min']) && $filters['min'] !== '') {
            $where[] = 'b.price >= ?';
            $params[] = (float) $filters['min'];
        }
        if (isset($filters['max']) && $filters['max'] !== '') {
            $where[] = 'b.price <= ?';
            $params[] = (float) $filters['max'];
        }
        return [implode(' AND ', $where), $params];
    }

    /** The 12 newest Listed books (P1). */
    public static function latest(int $limit = 12): array
    {
        $rows = static::query(
            'SELECT ' . self::CARD_SELECT . " FROM books b JOIN users u ON u.id = b.owner_id
              WHERE b.status = 'Listed' ORDER BY b.created_at DESC, b.id DESC LIMIT $limit"
        )->fetchAll();
        return static::many($rows);
    }

    /** Course codes with Listed books, most books first (home page wall). */
    public static function listedCourseCodes(int $limit = 10): array
    {
        return static::query(
            "SELECT course_code, COUNT(*) AS n FROM books WHERE status = 'Listed'
              GROUP BY course_code ORDER BY n DESC, course_code LIMIT $limit"
        )->fetchAll();
    }

    /** The visible book with the longest passport (home page showcase). */
    public static function mostTravelled(): ?Book
    {
        $row = static::query(
            "SELECT b.*, COUNT(s.id) AS n FROM books b
               JOIN holds h ON h.book_id = b.id
               JOIN sales s ON s.hold_id = h.id
              WHERE b.status IN ('Listed', 'On hold', 'Sold')
              GROUP BY b.id ORDER BY n DESC, b.id LIMIT 1"
        )->fetch();
        return $row ? static::fromRow($row) : null;
    }

    /** One card-style book (P3). */
    public static function findWithDetails(int $id): ?Book
    {
        $row = static::query(
            'SELECT ' . self::CARD_SELECT . ' FROM books b JOIN users u ON u.id = b.owner_id WHERE b.id = ?',
            [$id]
        )->fetch();
        return $row ? static::fromRow($row) : null;
    }

    public static function ownedBy(int $ownerId, ?string $status = null): array
    {
        $sql = 'SELECT ' . self::CARD_SELECT . ' FROM books b JOIN users u ON u.id = b.owner_id WHERE b.owner_id = ?';
        $params = [$ownerId];
        if ($status !== null) {
            $sql .= ' AND b.status = ?';
            $params[] = $status;
        }
        return static::many(static::query($sql . ' ORDER BY b.created_at DESC, b.id DESC', $params)->fetchAll());
    }

    // State --------------------------------------------------------------

    public function isAvailable(): bool
    {
        $status = static::query('SELECT status FROM books WHERE id = ?', [$this->id])->fetchColumn();
        return $status === 'Listed';
    }

    /** BR-9: a book is in exactly one state. */
    public function setStatus(string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new RuntimeException("Unknown book status: $status");
        }
        static::query('UPDATE books SET status = ? WHERE id = ?', [$status, $this->id]);
        $this->status = $status;
    }

    public function hasEverBeenHeld(): bool
    {
        return (int) static::query('SELECT COUNT(*) FROM holds WHERE book_id = ?', [$this->id])->fetchColumn() > 0;
    }

    public function getActiveHold(): ?Hold
    {
        $row = static::query("SELECT * FROM holds WHERE book_id = ? AND status = 'Active' LIMIT 1", [$this->id])->fetch();
        return $row ? Hold::fromRow($row) : null;
    }

    /**
     * UC-7. Creates the hold and puts the book On hold in one transaction.
     * The row lock stops two buyers holding the same copy at once.
     */
    public function placeHold(Student $buyer, PickupPoint $point, string $time): Hold
    {
        return static::transaction(function () use ($buyer, $point, $time) {
            $status = static::query('SELECT status FROM books WHERE id = ? FOR UPDATE', [$this->id])->fetchColumn();
            if ($status !== 'Listed') {
                throw new RuntimeException('Sorry, this book was just held by someone else');
            }
            $hold = new Hold();
            $hold->bookId = $this->id;
            $hold->buyerId = $buyer->id;
            $hold->sellerId = $this->ownerId;
            $hold->pickupPointId = $point->id;
            $hold->pickupTime = $time;
            $hold->rescheduleCount = 0;
            $hold->status = 'Active';
            $hold->expiresAt = date('Y-m-d H:i:s', time() + Hold::DURATION); // BR-2
            $hold->save();
            $this->setStatus('On hold');
            return $hold;
        });
    }

    /** UC-10: completes the active hold, saves the sale, book becomes Sold. */
    public function confirmSale(?string $note): Sale
    {
        return static::transaction(function () use ($note) {
            $hold = $this->getActiveHold();
            if ($hold === null) {
                throw new RuntimeException('This book has no active hold');
            }
            $sale = $hold->complete($note);
            $this->setStatus('Sold');
            return $sale;
        });
    }

    /** REQ-21: every sale of this copy, newest first, with the seller's name. */
    public function getPassport(): array
    {
        return static::query(
            'SELECT s.id, s.price, s.passport_note, s.sold_at, u.name AS seller_name
               FROM sales s
               JOIN holds h ON h.id = s.hold_id
               JOIN users u ON u.id = h.seller_id
              WHERE h.book_id = ?
              ORDER BY s.sold_at DESC, s.id DESC',
            [$this->id]
        )->fetchAll();
    }

    /** REQ-9, Section 14.3. */
    public function suggestPrice(): float
    {
        return self::suggestFor($this->courseCode ?? '', $this->edition, $this->condition ?? 'Good');
    }

    public static function suggestFor(string $courseCode, ?string $edition, string $condition): float
    {
        $courseCode = self::normalizeCourseCode($courseCode);
        $avg = null;
        if ($courseCode !== '') {
            $avg = static::query(
                "SELECT AVG(price) FROM books
                  WHERE course_code = ? AND (edition <=> ?) AND status IN ('Listed', 'Sold')",
                [$courseCode, ($edition ?? '') !== '' ? $edition : null]
            )->fetchColumn();
        }
        $base = $avg !== null && $avg !== false ? (float) $avg : 200.0;
        $price = $base * (self::CONDITION_FACTOR[$condition] ?? 0.8);
        return (float) min(self::MAX_PRICE, round($price / 5) * 5);
    }

    /** PDF of the passport (REQ-31). */
    public function generatePassport(): string
    {
        return (new PdfService())->render('pdf/passport', [
            'book' => $this,
            'passport' => $this->getPassport(),
        ]);
    }

    // Photos -------------------------------------------------------------

    /** @return BookPhoto[] */
    public function getPhotos(): array
    {
        return $this->photos ??= BookPhoto::forBook($this->id);
    }

    public function deletePhotos(): void
    {
        foreach ($this->getPhotos() as $photo) {
            $photo->deleteWithFile();
        }
        $this->photos = [];
    }

    public function deletePhotoFiles(): void
    {
        foreach ($this->getPhotos() as $photo) {
            $photo->deleteFile();
        }
    }

    public function getOwner(): ?User
    {
        return User::find($this->ownerId);
    }
}
