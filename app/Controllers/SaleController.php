<?php
namespace App\Controllers;

use App\Models\Book;
use App\Models\Hold;
use App\Models\PickupPoint;
use App\Models\Rating;
use App\Models\Sale;
use App\Services\PdfService;

class SaleController extends Controller
{
    /** P12. UC-10, UC-11, REQ-18, REQ-20 */
    public function confirm(int $holdId): void
    {
        $student = $this->student();
        $hold = Hold::find($holdId);
        if (!$hold || $hold->sellerId !== $student->id) {
            $this->forbidden();
        }
        if (!$hold->isActive()) {
            $this->session->flash('error', 'This hold is no longer active');
            $this->redirect('/my/holds');
        }
        $note = $this->input('passport_note');
        if (mb_strlen($note) > 300) {
            $this->session->flash('error', 'Max 300 characters');
            $this->redirect('/my/holds');
        }

        $sale = $student->confirmSale($hold->getBook(), $note);
        $this->session->flash('success', 'Sale confirmed. Download the receipt or rate the buyer below.');
        $this->redirect('/my/orders?tab=sales&highlight=' . $sale->id);
    }

    /** P13. UC-13, REQ-22, BR-8 */
    public function rate(int $saleId): void
    {
        $student = $this->student();
        $sale = Sale::find($saleId);
        $hold = $sale ? $sale->getHold() : null;
        if (!$hold || !$hold->involves($student->id)) {
            $this->forbidden();
        }
        $role = $hold->buyerId === $student->id ? 'buyer' : 'seller';
        $tab = $role === 'buyer' ? 'orders' : 'sales';
        $stars = (int) $this->input('stars');
        if ($stars < 1 || $stars > 5) {
            $this->session->flash('error', 'Choose 1 to 5 stars');
            $this->redirect('/my/orders?tab=' . $tab);
        }
        if (Rating::exists($sale->id, $role)) {
            $this->session->flash('error', 'You already rated this sale');
            $this->redirect('/my/orders?tab=' . $tab);
        }
        try {
            $student->rate($sale, $stars);
        } catch (\PDOException $e) {
            $this->session->flash('error', 'You already rated this sale'); // unique key caught a double submit
            $this->redirect('/my/orders?tab=' . $tab);
        }
        $this->session->flash('success', 'Thanks, your rating is saved.');
        $this->redirect('/my/orders?tab=' . $tab);
    }

    /** REQ-30: buyer, seller or admin. */
    public function receipt(int $saleId): void
    {
        $this->requireLogin();
        $user = $this->currentUser();
        $sale = Sale::find($saleId);
        if (!$sale) {
            $this->notFound();
        }
        $hold = $sale->getHold();
        if (!$user->isAdmin() && !$hold->involves($user->id)) {
            $this->forbidden();
        }
        PdfService::download($sale->generateReceipt(), 'bookloop-receipt-' . $sale->id . '.pdf');
    }

    /** REQ-31: anyone who can see the book. */
    public function passport(int $bookId): void
    {
        $book = Book::find($bookId);
        $user = $this->session->user();
        if (!$book || ($book->status === 'Removed' && !($user && $user->isAdmin()))) {
            $this->notFound();
        }
        PdfService::download($book->generatePassport(), 'bookloop-passport-' . $book->id . '.pdf');
    }

    /** P10, tabs "Orders" and "Sales" (REQ-19) */
    public function myOrdersAndSales(): void
    {
        $tab = $this->input('tab') === 'sales' ? 'sales' : 'orders';
        $this->renderMyPage($tab);
    }

    /** One page, three tabs: active holds, orders, sales. */
    public function renderMyPage(string $tab): void
    {
        $student = $this->student();
        $holds = $student->getHolds();
        $this->render('holds/index', [
            'title' => 'My holds, orders and sales',
            'tab' => $tab,
            'user' => $student,
            'holds' => $holds,
            'orders' => $student->getOrders(),
            'sales' => $student->getSales(),
            'points' => PickupPoint::getActive(),
            'highlight' => (int) $this->input('highlight', 0),
        ]);
    }
}
