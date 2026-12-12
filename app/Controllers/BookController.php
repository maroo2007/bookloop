<?php
namespace App\Controllers;

use App\Models\Book;
use App\Models\BookPhoto;
use App\Models\Hold;
use App\Models\PickupPoint;
use App\Models\Student;

class BookController extends Controller
{
    /** P3. UC-4 */
    public function show(int $id): void
    {
        $book = Book::findWithDetails($id);
        $user = $this->session->user();
        if (!$book || ($book->status === 'Removed' && !($user && $user->isAdmin()))) {
            $this->notFound();
        }

        $isStudent = $user && !$user->isAdmin();
        $isOwner = $isStudent && $user->id === $book->ownerId;
        $canHold = $isStudent && !$isOwner && $book->status === 'Listed';

        $this->render('books/show', [
            'title' => $book->title,
            'book' => $book,
            'photos' => $book->getPhotos(),
            'passport' => $book->getPassport(),
            'user' => $user,
            'isOwner' => $isOwner,
            'canHold' => $canHold,
            'points' => $canHold ? PickupPoint::getActive() : [],
            'slots' => $canHold ? Hold::slots() : [],
            'activeHolds' => $isStudent ? $user->countActiveHolds() : 0,
        ]);
    }

    /** P6 */
    public function create(): void
    {
        $student = $this->student();
        $form = $this->session->takeForm();
        $bought = $student->getBoughtBooks();
        $relistId = (int) ($form['old']['relist_book_id'] ?? $this->input('relist', 0));
        $this->render('books/form', [
            'title' => 'Sell a book',
            'mode' => 'create',
            'book' => null,
            'photos' => [],
            'bought' => $bought,
            'relistId' => $relistId,
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    /** REQ-9: JSON for the live "Suggested: 180 EGP" hint. */
    public function suggestPrice(): void
    {
        $this->student();
        $condition = $this->input('condition', 'Good');
        if (!in_array($condition, Book::CONDITIONS, true)) {
            $condition = 'Good';
        }
        $price = Book::suggestFor($this->input('course_code'), $this->input('edition') ?: null, $condition);
        header('Content-Type: application/json');
        echo json_encode(['price' => $price, 'label' => 'Suggested: ' . price($price)]);
    }

    /** UC-6, REQ-6, REQ-23 */
    public function store(): void
    {
        $student = $this->student();
        $relistId = (int) $this->input('relist_book_id', 0);
        $relistBook = null;
        if ($relistId) {
            foreach ($student->getBoughtBooks() as $b) {
                if ($b->id === $relistId) {
                    $relistBook = $b;
                }
            }
            if (!$relistBook) {
                $this->backWithErrors('/books/new', $_POST, [], 'You can only relist a book you bought.');
            }
        }

        $data = $this->bookInput($relistBook);
        $errors = $this->validateBook($data);
        [$photos, $photoError] = $this->collectPhotos(0);
        if ($photoError) {
            $errors['photos'] = $photoError;
        }
        if ($errors) {
            $this->backWithErrors('/books/new', array_merge($data, ['relist_book_id' => $relistId]), $errors);
        }

        $book = $relistBook
            ? $student->relistBook($relistBook, $data, $photos)
            : $student->listBook($data, $photos);

        $this->notify('book.listed', ['book' => $book]);
        $this->session->flash('success', 'Your book is listed');
        $this->redirect('/books/' . $book->id);
    }

    /** P7 */
    public function edit(int $id): void
    {
        $student = $this->student();
        $book = $this->ownedListedBook($student, $id);
        $form = $this->session->takeForm();
        $this->render('books/form', [
            'title' => 'Edit listing',
            'mode' => 'edit',
            'book' => $book,
            'photos' => $book->getPhotos(),
            'bought' => [],
            'relistId' => 0,
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    /** REQ-7, REQ-8 */
    public function update(int $id): void
    {
        $student = $this->student();
        $book = $this->ownedListedBook($student, $id);

        $data = $this->bookInput(null);
        $errors = $this->validateBook($data);

        $remove = array_map('intval', (array) ($_POST['remove_photos'] ?? []));
        $current = count(array_filter($book->getPhotos(), fn($p) => !in_array($p->id, $remove, true)));
        [$photos, $photoError] = $this->collectPhotos($current);
        if ($photoError) {
            $errors['photos'] = $photoError;
        }
        if ($errors) {
            $this->backWithErrors('/books/' . $id . '/edit', $data, $errors);
        }

        $student->editListing($book, $data + ['photos' => $photos, 'removePhotoIds' => $remove]);
        $this->session->flash('success', 'Changes saved');
        $this->redirect('/books/' . $id);
    }

    /** REQ-7, REQ-8 */
    public function destroy(int $id): void
    {
        $student = $this->student();
        $book = Book::find($id);
        if (!$book || $book->ownerId !== $student->id) {
            $this->forbidden();
        }
        if ($book->status === 'On hold') {
            $this->session->flash('error', "You can't edit or delete while the book is on hold");
            $this->redirect('/books/' . $id);
        }
        if ($book->status !== 'Listed') {
            $this->session->flash('error', "You can't delete this book now (it is {$book->status})");
            $this->redirect('/my/listings');
        }
        $student->deleteListing($book);
        $this->session->flash('success', 'Listing deleted');
        $this->redirect('/my/listings');
    }

    /** P8 */
    public function myListings(): void
    {
        $student = $this->student();
        $filter = $this->input('status');
        $all = $student->getListings();
        $counts = array_fill_keys(Book::STATUSES, 0);
        foreach ($all as $b) {
            $counts[$b->status]++;
        }
        $books = in_array($filter, Book::STATUSES, true)
            ? array_values(array_filter($all, fn($b) => $b->status === $filter))
            : $all;
        $this->render('books/mine', [
            'title' => 'My listings',
            'books' => $books,
            'filter' => in_array($filter, Book::STATUSES, true) ? $filter : 'All',
            'counts' => $counts,
            'total' => count($all),
        ]);
    }

    // Helpers -------------------------------------------------------------

    private function ownedListedBook(Student $student, int $id): Book
    {
        $book = Book::find($id);
        if (!$book || $book->ownerId !== $student->id) {
            $this->forbidden();
        }
        if ($book->status === 'On hold') {
            $this->session->flash('error', "You can't edit or delete while the book is on hold");
            $this->redirect('/books/' . $id);
        }
        if ($book->status !== 'Listed') {
            $this->session->flash('error', "You can't edit this book now (it is {$book->status})");
            $this->redirect('/books/' . $id);
        }
        return $book;
    }

    private function bookInput(?Book $relist): array
    {
        $data = [
            'title' => $this->input('title'),
            'author' => $this->input('author'),
            'edition' => $this->input('edition'),
            'courseCode' => Book::normalizeCourseCode($this->input('course_code')),
            'condition' => $this->input('condition'),
            'price' => $this->input('price'),
        ];
        if ($relist) {
            // Title, author, edition and course code come from the bought copy (read-only).
            $data['title'] = $relist->title;
            $data['author'] = $relist->author;
            $data['edition'] = (string) $relist->edition;
            $data['courseCode'] = $relist->courseCode;
        }
        return $data;
    }

    private function validateBook(array $data): array
    {
        return $this->validate($data, [
            'title' => [['required', 'Required'], ['max:200', 'Max 200 characters']],
            'author' => [['required', 'Required'], ['max:150', 'Max 150 characters']],
            'edition' => [['max:30', 'Max 30 characters']],
            'courseCode' => [['required', 'Enter a course code like CS201'], ['regex:/^[A-Z0-9]{1,20}$/', 'Enter a course code like CS201']],
            'condition' => [['required', 'Choose the condition'], ['in:' . implode(',', Book::CONDITIONS), 'Choose the condition']],
            'price' => [['required', 'Price must be between 0 and 2,000 EGP'], ['between:0,' . Book::MAX_PRICE, 'Price must be between 0 and 2,000 EGP']],
        ]);
    }

    /**
     * NFR-10: 1 to 5 photos in total, JPG/PNG checked with finfo, max 2 MB each.
     * Returns [validated photos, error message or null].
     */
    private function collectPhotos(int $alreadyKept): array
    {
        $files = $_FILES['photos'] ?? null;
        $photos = [];
        if ($files && is_array($files['name'])) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            foreach ($files['name'] as $i => $name) {
                $error = $files['error'][$i];
                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $files['size'][$i] > UPLOAD_MAX_BYTES) {
                    return [[], 'Max 2 MB per photo'];
                }
                if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($files['tmp_name'][$i])) {
                    return [[], 'That photo could not be uploaded. Try again.'];
                }
                $mime = $finfo->file($files['tmp_name'][$i]);
                if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
                    return [[], 'JPG or PNG only'];
                }
                $photos[] = ['tmp' => $files['tmp_name'][$i], 'mime' => $mime];
            }
        }
        $total = $alreadyKept + count($photos);
        if ($total < 1 || $total > UPLOAD_MAX_PHOTOS) {
            return [[], 'Add 1 to 5 photos'];
        }
        return [$photos, null];
    }
}
