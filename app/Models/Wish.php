<?php
namespace App\Models;

class Wish extends Model
{
    protected static string $table = 'wishes';
    protected static array $columns = ['student_id', 'title', 'course_code'];

    public $studentId;
    public $title;
    public $courseCode;
    public $createdAt;

    public function fill(array $row): void
    {
        parent::fill($row);
        $this->studentId = $this->studentId !== null ? (int) $this->studentId : null;
    }

    public static function forStudent(int $studentId): array
    {
        return static::many(static::query(
            'SELECT * FROM wishes WHERE student_id = ? ORDER BY created_at DESC, id DESC',
            [$studentId]
        )->fetchAll());
    }

    /**
     * Section 11: same course code (case and spaces ignored), or the wish title
     * appears in the book title, or the book title appears in the wish title.
     */
    public function matches(Book $book): bool
    {
        if ($this->courseCode !== null && $this->courseCode !== ''
            && Book::normalizeCourseCode($this->courseCode) === Book::normalizeCourseCode($book->courseCode)) {
            return true;
        }
        if ($this->title !== null && trim($this->title) !== '') {
            $wish = mb_strtolower(trim($this->title));
            $title = mb_strtolower(trim($book->title));
            return str_contains($title, $wish) || str_contains($wish, $title);
        }
        return false;
    }

    /** Wishes of other students that match a newly listed book (REQ-25). */
    public static function findMatching(Book $book): array
    {
        $candidates = static::many(static::query(
            'SELECT * FROM wishes WHERE student_id <> ?',
            [$book->ownerId]
        )->fetchAll());
        return array_values(array_filter($candidates, fn(Wish $w) => $w->matches($book)));
    }

    /** "Linear Algebra (MATH201)" style label. */
    public function label(): string
    {
        $parts = array_filter([$this->title, $this->courseCode ? '(' . $this->courseCode . ')' : null]);
        return implode(' ', $parts);
    }
}
