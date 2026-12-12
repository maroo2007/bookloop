<?php
namespace App\Models;

use App\Services\PdfService;

class Sale extends Model
{
    protected static string $table = 'sales';
    protected static array $columns = ['hold_id', 'price', 'passport_note'];

    public $holdId;
    public $price;
    public $passportNote;
    public $soldAt;

    public function fill(array $row): void
    {
        parent::fill($row);
        $this->holdId = $this->holdId !== null ? (int) $this->holdId : null;
    }

    public function getHold(): Hold
    {
        return Hold::find($this->holdId);
    }

    public function hasRating(string $raterRole): bool
    {
        return Rating::exists($this->id, $raterRole);
    }

    /** Everything a receipt or the admin sales table needs. */
    public function details(): array
    {
        return static::query(
            'SELECT s.*, b.id AS book_id, b.title, b.author, b.course_code,
                    ub.name AS buyer_name, us.name AS seller_name, pp.name AS point_name, h.pickup_time,
                    h.buyer_id, h.seller_id
               FROM sales s
               JOIN holds h ON h.id = s.hold_id
               JOIN books b ON b.id = h.book_id
               JOIN users ub ON ub.id = h.buyer_id
               JOIN users us ON us.id = h.seller_id
               JOIN pickup_points pp ON pp.id = h.pickup_point_id
              WHERE s.id = ?',
            [$this->id]
        )->fetch();
    }

    /** REQ-37: all sales between two dates (inclusive), newest first. */
    public static function between(string $from, string $to): array
    {
        return static::query(
            'SELECT s.*, b.id AS book_id, b.title, b.course_code,
                    ub.name AS buyer_name, us.name AS seller_name, pp.name AS point_name
               FROM sales s
               JOIN holds h ON h.id = s.hold_id
               JOIN books b ON b.id = h.book_id
               JOIN users ub ON ub.id = h.buyer_id
               JOIN users us ON us.id = h.seller_id
               JOIN pickup_points pp ON pp.id = h.pickup_point_id
              WHERE s.sold_at >= ? AND s.sold_at < DATE_ADD(?, INTERVAL 1 DAY)
              ORDER BY s.sold_at DESC',
            [$from, $to]
        )->fetchAll();
    }

    /** REQ-30: PDF receipt. */
    public function generateReceipt(): string
    {
        return (new PdfService())->render('pdf/receipt', ['sale' => $this->details()]);
    }
}
