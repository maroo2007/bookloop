<?php
namespace App\Models;

class PickupPoint extends Model
{
    protected static string $table = 'pickup_points';
    protected static array $columns = ['name', 'description', 'is_active'];

    public $name;
    public $description;
    public $isActive = 1;

    // From allWithUsage()
    public $holdCount = 0;

    /** BR-5: only active points can be chosen. */
    public static function getActive(): array
    {
        return static::many(static::query('SELECT * FROM pickup_points WHERE is_active = 1 ORDER BY id')->fetchAll());
    }

    public static function allWithUsage(): array
    {
        return static::many(static::query(
            'SELECT p.*, (SELECT COUNT(*) FROM holds h WHERE h.pickup_point_id = p.id) AS hold_count
               FROM pickup_points p ORDER BY p.is_active DESC, p.name'
        )->fetchAll());
    }

    public function isActive(): bool
    {
        return (bool) $this->isActive;
    }

    public function isUsed(): bool
    {
        return (int) static::query('SELECT COUNT(*) FROM holds WHERE pickup_point_id = ?', [$this->id])->fetchColumn() > 0;
    }
}
