<?php
namespace App\Models;

class Rating extends Model
{
    protected static string $table = 'ratings';
    protected static array $columns = ['sale_id', 'rater_role', 'stars'];

    public $saleId;
    public $raterRole;
    public $stars;
    public $createdAt;

    /** BR-8: one rating per side per sale. */
    public static function exists(int $saleId, string $raterRole): bool
    {
        return (int) static::query(
            'SELECT COUNT(*) FROM ratings WHERE sale_id = ? AND rater_role = ?',
            [$saleId, $raterRole]
        )->fetchColumn() > 0;
    }
}
