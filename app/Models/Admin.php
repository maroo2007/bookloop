<?php
namespace App\Models;

use App\Core\UserFactory;
use App\Services\PdfService;

class Admin extends User
{
    public const USERS_PER_PAGE = 15;

    /** REQ-33: search by name or email, with listing and sale counts. */
    public function searchUsers(string $text, int $page = 1, ?int &$total = null): array
    {
        $where = '1 = 1';
        $params = [];
        if (trim($text) !== '') {
            $where = '(u.name LIKE ? OR u.email LIKE ?)';
            $params = ['%' . trim($text) . '%', '%' . trim($text) . '%'];
        }
        $total = (int) static::query("SELECT COUNT(*) FROM users u WHERE $where", $params)->fetchColumn();
        $offset = (max(1, $page) - 1) * self::USERS_PER_PAGE;
        $rows = static::query(
            "SELECT u.*,
                    (SELECT COUNT(*) FROM books b WHERE b.owner_id = u.id) AS listings_count,
                    (SELECT COUNT(*) FROM holds h WHERE h.seller_id = u.id AND h.status = 'Completed') AS sales_count
               FROM users u WHERE $where
              ORDER BY u.created_at DESC, u.id DESC
              LIMIT " . self::USERS_PER_PAGE . " OFFSET $offset",
            $params
        )->fetchAll();
        return array_map(function ($row) {
            $user = UserFactory::create($row);
            $user->listingsCount = (int) $row['listings_count'];
            $user->salesCount = (int) $row['sales_count'];
            return $user;
        }, $rows);
    }

    /** REQ-34: a blocked user can't log in. */
    public function blockUser(User $user): void
    {
        $user->isBlocked = 1;
        $user->save();
    }

    /** Same delete-or-anonymise rule as a student deleting their own account. */
    public function deleteUser(User $user): void
    {
        $user->deleteAccount();
    }

    /** REQ-35 */
    public function removeListing(Book $book): void
    {
        $book->setStatus('Removed');
    }

    public function addPickupPoint(string $name, ?string $description, bool $active = true): PickupPoint
    {
        $point = new PickupPoint();
        $point->name = $name;
        $point->description = $description !== '' ? $description : null;
        $point->isActive = $active ? 1 : 0;
        $point->save();
        return $point;
    }

    public function editPickupPoint(PickupPoint $point, array $details): void
    {
        $point->name = $details['name'];
        $point->description = ($details['description'] ?? '') !== '' ? $details['description'] : null;
        $point->isActive = !empty($details['isActive']) ? 1 : 0;
        $point->save();
    }

    /** REQ-36: delete if unused, otherwise deactivate. Returns true if it was deleted. */
    public function deletePickupPoint(PickupPoint $point): bool
    {
        if ($point->isUsed()) {
            $point->isActive = 0;
            $point->save();
            return false;
        }
        $point->delete();
        return true;
    }

    /** REQ-37 */
    public function viewAllSales(string $from, string $to): array
    {
        return Sale::between($from, $to);
    }

    /** REQ-32: monthly PDF for 'YYYY-MM'. */
    public function generateMonthlyReport(string $month): string
    {
        $start = $month . '-01';
        $end = date('Y-m-d', strtotime("$start +1 month"));

        $totals = static::query(
            'SELECT COUNT(*) AS books_sold, COALESCE(SUM(price), 0) AS total_value FROM sales WHERE sold_at >= ? AND sold_at < ?',
            [$start, $end]
        )->fetch();

        // Requested course codes: wishes posted + holds created that month.
        $topCourses = static::query(
            'SELECT code, COUNT(*) AS requests FROM (
                 SELECT course_code AS code FROM wishes WHERE course_code IS NOT NULL AND created_at >= ? AND created_at < ?
                 UNION ALL
                 SELECT b.course_code FROM holds h JOIN books b ON b.id = h.book_id WHERE h.created_at >= ? AND h.created_at < ?
             ) t GROUP BY code ORDER BY requests DESC, code LIMIT 5',
            [$start, $end, $start, $end]
        )->fetchAll();

        $topSellers = static::query(
            'SELECT u.name, COUNT(*) AS sales, SUM(s.price) AS value
               FROM sales s JOIN holds h ON h.id = s.hold_id JOIN users u ON u.id = h.seller_id
              WHERE s.sold_at >= ? AND s.sold_at < ?
              GROUP BY u.id, u.name ORDER BY sales DESC, value DESC LIMIT 5',
            [$start, $end]
        )->fetchAll();

        return (new PdfService())->render('pdf/monthly', [
            'month' => $month,
            'booksSold' => (int) $totals['books_sold'],
            'totalValue' => (float) $totals['total_value'],
            'topCourses' => $topCourses,
            'topSellers' => $topSellers,
        ]);
    }

    /** P17 quick counts. */
    public function dashboardCounts(): array
    {
        $monthStart = date('Y-m-01');
        return [
            'students' => (int) static::query("SELECT COUNT(*) FROM users WHERE role = 'student' AND email NOT LIKE '%@invalid'")->fetchColumn(),
            'listed' => (int) static::query("SELECT COUNT(*) FROM books WHERE status = 'Listed'")->fetchColumn(),
            'activeHolds' => (int) static::query("SELECT COUNT(*) FROM holds WHERE status = 'Active'")->fetchColumn(),
            'salesThisMonth' => (int) static::query('SELECT COUNT(*) FROM sales WHERE sold_at >= ?', [$monthStart])->fetchColumn(),
        ];
    }

    /** P19: a user's holds, as buyer or seller. */
    public function holdsOf(User $user): array
    {
        return Hold::listFor('(h.buyer_id = ? OR h.seller_id = ?)', [$user->id, $user->id], 'h.created_at DESC', $user->id);
    }
}
