<?php
namespace App\Models;

use App\Core\Database;
use PDO;
use PDOStatement;

/**
 * Base class of every model. Columns are snake_case in MySQL and camelCase here.
 * Every query goes through query(), which always uses prepared statements (NFR-6).
 */
abstract class Model
{
    protected PDO $db;
    protected static string $table = '';
    /** Columns saved by save(), besides id. */
    protected static array $columns = [];
    /** Column => property names that don't follow the camelCase rule. */
    protected static array $map = [];

    public ?int $id = null;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public static function find(int $id): ?static
    {
        $row = static::query('SELECT * FROM ' . static::$table . ' WHERE id = ?', [$id])->fetch();
        return $row ? static::fromRow($row) : null;
    }

    public static function fromRow(array $row): static
    {
        $model = new static();
        $model->fill($row);
        return $model;
    }

    /** Copy a database row (plus any joined extras) into properties. */
    public function fill(array $row): void
    {
        foreach ($row as $column => $value) {
            $prop = static::$map[$column] ?? lcfirst(str_replace('_', '', ucwords($column, '_')));
            if (property_exists($this, $prop)) {
                $this->$prop = $value;
            }
        }
        if ($this->id !== null) {
            $this->id = (int) $this->id;
        }
    }

    /** Insert when new, update otherwise. */
    public function save(): void
    {
        $values = [];
        foreach (static::$columns as $column) {
            $values[$column] = $this->{$this->propFor($column)};
        }

        if ($this->id === null) {
            $values = array_filter($values, fn($v) => $v !== null); // let MySQL fill defaults
            $cols = array_keys($values);
            $sql = sprintf(
                'INSERT INTO %s (%s) VALUES (%s)',
                static::$table,
                implode(', ', $cols),
                implode(', ', array_fill(0, count($cols), '?'))
            );
            static::query($sql, array_values($values));
            $this->id = (int) static::connection()->lastInsertId();
            $this->refresh();
        } else {
            $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($values)));
            static::query('UPDATE ' . static::$table . " SET $sets WHERE id = ?", [...array_values($values), $this->id]);
        }
    }

    public function delete(): void
    {
        if ($this->id !== null) {
            static::query('DELETE FROM ' . static::$table . ' WHERE id = ?', [$this->id]);
        }
    }

    /** Reload defaults (created_at, status...) written by MySQL. */
    public function refresh(): void
    {
        $row = static::query('SELECT * FROM ' . static::$table . ' WHERE id = ?', [$this->id])->fetch();
        if ($row) {
            $this->fill($row);
        }
    }

    protected static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = static::connection()->prepare($sql);
        foreach (array_values($params) as $i => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : (is_bool($value) ? PDO::PARAM_BOOL : (is_null($value) ? PDO::PARAM_NULL : PDO::PARAM_STR));
            $stmt->bindValue($i + 1, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    protected static function connection(): PDO
    {
        return Database::getInstance()->getConnection();
    }

    /** Build models from many rows. */
    protected static function many(array $rows): array
    {
        return array_map(fn($row) => static::fromRow($row), $rows);
    }

    private function propFor(string $column): string
    {
        return static::$map[$column] ?? lcfirst(str_replace('_', '', ucwords($column, '_')));
    }

    /** Run a callback inside one database transaction. */
    public static function transaction(callable $work)
    {
        $pdo = static::connection();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
