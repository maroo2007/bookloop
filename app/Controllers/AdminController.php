<?php
namespace App\Controllers;

use App\Models\Admin;
use App\Models\Book;
use App\Models\PickupPoint;
use App\Models\User;

class AdminController extends Controller
{
    /** P17 */
    public function dashboard(): void
    {
        $admin = $this->admin();
        $this->render('admin/dashboard', [
            'title' => 'Admin home',
            'counts' => $admin->dashboardCounts(),
        ]);
    }

    /** P18. REQ-33 */
    public function users(): void
    {
        $admin = $this->admin();
        $q = $this->input('q');
        $page = max(1, (int) $this->input('page', 1));
        $total = 0;
        $users = $admin->searchUsers($q, $page, $total);
        $this->render('admin/users', [
            'title' => 'Users',
            'users' => $users,
            'q' => $q,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / Admin::USERS_PER_PAGE)),
            'total' => $total,
        ]);
    }

    /** P19 */
    public function viewUser(int $id): void
    {
        $admin = $this->admin();
        $user = User::find($id);
        if (!$user) {
            $this->notFound();
        }
        $this->render('admin/user', [
            'title' => $user->name,
            'person' => $user,
            'rating' => $user->ratingSummary(),
            'listings' => Book::ownedBy($user->id),
            'holds' => $admin->holdsOf($user),
        ]);
    }

    /** REQ-33, REQ-34 */
    public function block(int $id): void
    {
        $admin = $this->admin();
        $user = User::find($id);
        if (!$user) {
            $this->notFound();
        }
        if ($user->isAdmin()) {
            $this->session->flash('error', "Admins can't be blocked here.");
            $this->redirect('/admin/users/' . $id);
        }
        $admin->blockUser($user);
        $this->session->flash('success', 'User blocked; they can no longer log in');
        $this->redirect('/admin/users/' . $id);
    }

    /** REQ-33: delete or anonymise (Section 5). */
    public function deleteUser(int $id): void
    {
        $admin = $this->admin();
        $user = User::find($id);
        if (!$user) {
            $this->notFound();
        }
        if ($user->isAdmin()) {
            $this->session->flash('error', "Admins can't be deleted here.");
            $this->redirect('/admin/users/' . $id);
        }
        if ($user->hasActiveHold()) {
            $this->session->flash('error', 'This user has an active hold. Wait until it is finished, cancelled or expired.');
            $this->redirect('/admin/users/' . $id);
        }
        $admin->deleteUser($user);
        $this->session->flash('success', 'User deleted');
        $this->redirect('/admin/users');
    }

    /** P3 admin button. UC-18, REQ-35 */
    public function removeListing(int $id): void
    {
        $admin = $this->admin();
        $book = Book::find($id);
        if (!$book) {
            $this->notFound();
        }
        if ($book->status === 'On hold') {
            $this->session->flash('error', 'This book is on hold. Wait until the hold ends, then remove it.');
            $this->redirect('/books/' . $id);
        }
        $admin->removeListing($book);
        $this->session->flash('success', 'Listing removed');
        $this->redirect('/books/' . $id);
    }

    /** P20. REQ-36 */
    public function pickupPoints(): void
    {
        $this->admin();
        $form = $this->session->takeForm();
        $editId = (int) $this->input('edit', 0);
        $this->render('admin/pickup_points', [
            'title' => 'Pickup points',
            'points' => PickupPoint::allWithUsage(),
            'editing' => $editId ? PickupPoint::find($editId) : null,
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    /** Add (no id) or edit (with id). */
    public function savePickupPoint(): void
    {
        $admin = $this->admin();
        $id = (int) $this->input('id', 0);
        $data = [
            'name' => $this->input('name'),
            'description' => $this->input('description'),
            'isActive' => !empty($_POST['is_active']),
        ];
        $errors = $this->validate($data, [
            'name' => [['required', 'Enter a name'], ['max:100', 'Max 100 characters']],
            'description' => [['max:255', 'Max 255 characters']],
        ]);
        if ($errors) {
            $this->backWithErrors('/admin/pickup-points' . ($id ? '?edit=' . $id : ''), $data, $errors);
        }
        if ($id) {
            $point = PickupPoint::find($id);
            if (!$point) {
                $this->notFound();
            }
            $admin->editPickupPoint($point, $data);
            $this->session->flash('success', 'Pickup point saved');
        } else {
            $admin->addPickupPoint($data['name'], $data['description'], $data['isActive']);
            $this->session->flash('success', 'Pickup point added');
        }
        $this->redirect('/admin/pickup-points');
    }

    public function deletePickupPoint(int $id): void
    {
        $admin = $this->admin();
        $point = PickupPoint::find($id);
        if (!$point) {
            $this->notFound();
        }
        $deleted = $admin->deletePickupPoint($point);
        $this->session->flash('success', $deleted ? 'Pickup point deleted' : 'This point is used by holds, so it was deactivated instead');
        $this->redirect('/admin/pickup-points');
    }

    /** P21. REQ-37 */
    public function sales(): void
    {
        $admin = $this->admin();
        $from = $this->input('from') ?: date('Y-m-01');
        $to = $this->input('to') ?: date('Y-m-t');
        $errors = [];
        $validDate = fn($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        if (!$validDate($from) || !$validDate($to)) {
            $errors['from'] = 'Enter valid dates';
        } elseif ($from > $to) {
            $errors['from'] = 'Start date must be before end date';
        }
        $sales = $errors ? [] : $admin->viewAllSales($from, $to);
        $this->render('admin/sales', [
            'title' => 'Sales',
            'from' => $from,
            'to' => $to,
            'sales' => $sales,
            'totalValue' => array_sum(array_map(fn($s) => (float) $s['price'], $sales)),
            'errors' => $errors,
        ]);
    }
}
