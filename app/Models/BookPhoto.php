<?php
namespace App\Models;

class BookPhoto extends Model
{
    protected static string $table = 'book_photos';
    protected static array $columns = ['book_id', 'file_path'];

    public $bookId;
    public $filePath;

    public function fill(array $row): void
    {
        parent::fill($row);
        $this->bookId = $this->bookId !== null ? (int) $this->bookId : null;
    }

    public static function forBook(int $bookId): array
    {
        return static::many(static::query('SELECT * FROM book_photos WHERE book_id = ? ORDER BY id', [$bookId])->fetchAll());
    }

    public static function countForBook(int $bookId): int
    {
        return (int) static::query('SELECT COUNT(*) FROM book_photos WHERE book_id = ?', [$bookId])->fetchColumn();
    }

    public static function uploadDir(): string
    {
        return dirname(__DIR__, 2) . '/public/uploads';
    }

    /**
     * Save a checked JPG/PNG under a random name, resized to max UPLOAD_MAX_SIDE px (NFR-2, NFR-10).
     */
    public static function store(int $bookId, string $tmpPath, string $mime): BookPhoto
    {
        $ext = $mime === 'image/png' ? 'png' : 'jpg';
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $target = self::uploadDir() . '/' . $name;

        if (!self::resizeInto($tmpPath, $target, $mime)) {
            copy($tmpPath, $target);
        }

        $photo = new BookPhoto();
        $photo->bookId = $bookId;
        $photo->filePath = 'uploads/' . $name;
        $photo->save();
        return $photo;
    }

    private static function resizeInto(string $src, string $target, string $mime): bool
    {
        if (!function_exists('imagecreatefromjpeg')) {
            return false;
        }
        $img = $mime === 'image/png' ? @imagecreatefrompng($src) : @imagecreatefromjpeg($src);
        if (!$img) {
            return false;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $max = defined('UPLOAD_MAX_SIDE') ? UPLOAD_MAX_SIDE : 1200;
        $scale = min(1, $max / max($w, $h));
        if ($scale < 1) {
            $nw = (int) round($w * $scale);
            $nh = (int) round($h * $scale);
            $resized = imagecreatetruecolor($nw, $nh);
            if ($mime === 'image/png') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
            }
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }
        $ok = $mime === 'image/png' ? imagepng($img, $target, 7) : imagejpeg($img, $target, 82);
        imagedestroy($img);
        return $ok;
    }

    public function deleteFile(): void
    {
        $file = dirname(__DIR__, 2) . '/public/' . $this->filePath;
        // Seed photos are shared by every fresh import of seed.sql, so they are never deleted.
        if (str_starts_with($this->filePath, 'uploads/') && !str_starts_with($this->filePath, 'uploads/seed/') && is_file($file)) {
            @unlink($file);
        }
    }

    public function deleteWithFile(): void
    {
        $this->deleteFile();
        $this->delete();
    }
}
