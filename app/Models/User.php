<?php
namespace App\Models;

use App\Core\UserFactory;

abstract class User extends Model
{
    protected static string $table = 'users';
    protected static array $columns = ['name', 'email', 'phone', 'password_hash', 'role', 'is_blocked'];

    public $name;
    public $email;
    public $phone;
    public $passwordHash;
    public $role;
    public $isBlocked = 0;
    public $createdAt;

    // Filled by Admin::searchUsers()
    public $listingsCount = 0;
    public $salesCount = 0;

    public static function find(int $id): ?static
    {
        $row = static::query('SELECT * FROM users WHERE id = ?', [$id])->fetch();
        return $row ? UserFactory::create($row) : null;
    }

    public static function findByEmail(string $email): ?User
    {
        $row = static::query('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))])->fetch();
        return $row ? UserFactory::create($row) : null;
    }

    /** Checks the password (NFR-5). The caller logs the session in. */
    public function login(string $email, string $password): bool
    {
        return mb_strtolower(trim($email)) === $this->email && password_verify($password, $this->passwordHash);
    }

    public function logout(): void
    {
        session()->logout();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBlocked(): bool
    {
        return (bool) $this->isBlocked;
    }

    public function updateProfile(string $name, string $phone): void
    {
        $this->name = $name;
        $this->phone = $phone;
        $this->save();
    }

    public function changePassword(string $oldPw, string $newPw): bool
    {
        if (!password_verify($oldPw, $this->passwordHash)) {
            return false;
        }
        $this->passwordHash = password_hash($newPw, PASSWORD_DEFAULT);
        $this->save();
        return true;
    }

    /** @return Notification[] newest first */
    public function getNotifications(int $limit = 0): array
    {
        return Notification::forUser($this->id, $limit);
    }

    public function countUnreadNotifications(): int
    {
        return Notification::countUnread($this->id);
    }

    public function hasActiveHold(): bool
    {
        return (int) static::query(
            "SELECT COUNT(*) FROM holds WHERE status = 'Active' AND (buyer_id = ? OR seller_id = ?)",
            [$this->id, $this->id]
        )->fetchColumn() > 0;
    }

    /**
     * Law 151 / NFR-14. Delete the row if the user never took part in a hold,
     * otherwise anonymise it so other students' sales and passports stay correct.
     * The caller refuses first while the user has an Active hold.
     */
    public function deleteAccount(): void
    {
        $hasHolds = (int) static::query(
            'SELECT COUNT(*) FROM holds WHERE buyer_id = ? OR seller_id = ?',
            [$this->id, $this->id]
        )->fetchColumn() > 0;

        static::transaction(function () use ($hasHolds) {
            if (!$hasHolds) {
                foreach (Book::ownedBy($this->id) as $book) {
                    $book->deletePhotoFiles();
                }
                static::query('DELETE FROM books WHERE owner_id = ?', [$this->id]); // photos cascade
                static::query('DELETE FROM users WHERE id = ?', [$this->id]);      // wishes, notifications cascade
                return;
            }
            static::query("UPDATE books SET status = 'Removed' WHERE owner_id = ? AND status = 'Listed'", [$this->id]);
            static::query('DELETE FROM wishes WHERE student_id = ?', [$this->id]);
            static::query('DELETE FROM notifications WHERE user_id = ?', [$this->id]);
            $this->name = 'Deleted user';
            $this->email = 'deleted-' . $this->id . '@invalid';
            $this->phone = '';
            $this->passwordHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
            $this->isBlocked = 1;
            $this->save();
        });
    }

    /** Average stars this person received, and how many ratings (Section 5). */
    public function ratingSummary(): array
    {
        $row = static::query(
            "SELECT AVG(r.stars) AS avg_stars, COUNT(*) AS n
               FROM ratings r
               JOIN sales s ON s.id = r.sale_id
               JOIN holds h ON h.id = s.hold_id
              WHERE (r.rater_role = 'buyer' AND h.seller_id = ?)
                 OR (r.rater_role = 'seller' AND h.buyer_id = ?)",
            [$this->id, $this->id]
        )->fetch();
        return ['avg' => $row['avg_stars'] !== null ? (float) $row['avg_stars'] : null, 'count' => (int) $row['n']];
    }
}
