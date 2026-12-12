<?php
namespace App\Controllers;

use App\Models\Book;
use App\Models\Hold;
use App\Models\PickupPoint;
use App\Models\Student;

class HoldController extends Controller
{
    /** P9. UC-7, UC-8, REQ-13, REQ-14, BR-1, BR-3, BR-5 */
    public function store(int $bookId): void
    {
        $student = $this->student();
        $book = Book::find($bookId);
        if (!$book || $book->status === 'Removed') {
            $this->notFound();
        }
        $back = '/books/' . $bookId;

        if ($book->ownerId === $student->id) {
            $this->fail($back, "You can't hold your own book");
        }
        if ($student->countActiveHolds() >= Student::MAX_ACTIVE_HOLDS) {
            $this->fail($back, 'You already have 3 active holds');
        }
        if (!$book->isAvailable()) {
            $this->fail($back, 'Sorry, this book was just held by someone else');
        }
        $point = PickupPoint::find((int) $this->input('pickup_point_id'));
        if (!$point || !$point->isActive()) {
            $this->fail($back, 'Choose a pickup point from the list');
        }
        $time = $this->input('pickup_time');
        $until = date('Y-m-d H:i:s', time() + Hold::DURATION);
        if (!Hold::isValidSlot($time, $until)) {
            $this->fail($back, 'Pick a time within the 48-hour hold');
        }

        try {
            $hold = $student->holdBook($book, $point, date('Y-m-d H:i:s', strtotime($time)));
        } catch (\RuntimeException $e) {
            $this->fail($back, $e->getMessage());
        }

        $this->notify('hold.created', ['hold' => $hold, 'book' => $book, 'buyer' => $student, 'point' => $point]);
        $this->session->flash('success', 'Book held until ' . fmt_date($hold->expiresAt));
        $this->redirect('/my/holds');
    }

    /** P11. REQ-15, BR-4, BR-5 */
    public function reschedule(int $id): void
    {
        $student = $this->student();
        $hold = Hold::find($id);
        if (!$hold || !$hold->involves($student->id)) {
            $this->forbidden();
        }
        if (!$hold->isActive()) {
            $this->fail('/my/holds', 'This hold is no longer active');
        }
        if ($hold->reschedulesLeft() === 0) {
            $this->fail('/my/holds', 'You can reschedule only 2 times');
        }
        $time = $this->input('pickup_time');
        if (!Hold::isValidSlot($time, $hold->expiresAt)) {
            $this->fail('/my/holds', 'Pick a time before the hold ends (' . fmt_date($hold->expiresAt) . ')');
        }
        $point = PickupPoint::find((int) $this->input('pickup_point_id', $hold->pickupPointId));
        if (!$point || !$point->isActive()) {
            $this->fail('/my/holds', 'Choose a pickup point from the list');
        }

        if (!$student->reschedulePickup($hold, date('Y-m-d H:i:s', strtotime($time)), $point)) {
            $this->fail('/my/holds', 'You can reschedule only 2 times');
        }
        $this->notify('hold.rescheduled', ['hold' => $hold, 'point' => $point, 'by' => $student]);
        $this->session->flash('success', 'Pickup moved to ' . fmt_date($hold->pickupTime) . ' at ' . $point->name);
        $this->redirect('/my/holds');
    }

    /** REQ-16: the buyer cancels. */
    public function cancel(int $id): void
    {
        $student = $this->student();
        $hold = Hold::find($id);
        if (!$hold || $hold->buyerId !== $student->id) {
            $this->forbidden();
        }
        if (!$hold->isActive()) {
            $this->fail('/my/holds', 'This hold is no longer active');
        }
        $book = $hold->getBook();
        $student->cancelHold($hold);
        $this->notify('hold.cancelled', ['hold' => $hold, 'book' => $book, 'buyer' => $student]);
        $this->session->flash('success', 'Hold cancelled. ' . $book->title . ' is listed again.');
        $this->redirect('/my/holds');
    }

    /** P10, tab "Active holds" (REQ-19) */
    public function myHolds(): void
    {
        (new SaleController())->renderMyPage('holds');
    }

    private function fail(string $url, string $message): never
    {
        $this->session->flash('error', $message);
        $this->redirect($url);
    }
}
