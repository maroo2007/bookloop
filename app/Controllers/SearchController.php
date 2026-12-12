<?php
namespace App\Controllers;

use App\Models\Book;

class SearchController extends Controller
{
    /** P1 Home */
    public function index(): void
    {
        $latest = Book::latest(12);
        $passportBook = Book::mostTravelled();
        $this->render('home/index', [
            'title' => 'Used textbooks from students at your university',
            'latest' => $latest,
            'courseCodes' => Book::listedCourseCodes(8),
            'user' => $this->session->user(),
            'heroBooks' => array_slice($latest, 0, 6),
            'passportBook' => $passportBook,
            'passportEntries' => $passportBook ? $passportBook->getPassport() : [],
            'scripts3d' => true,
        ]);
    }

    /** P2. UC-3, REQ-10, REQ-11 */
    public function search(): void
    {
        $q = mb_substr($this->input('q'), 0, 100);
        $conditions = array_values(array_intersect((array) ($_GET['condition'] ?? []), Book::CONDITIONS));
        $min = $this->input('min');
        $max = $this->input('max');
        $page = max(1, (int) $this->input('page', 1));

        $errors = $this->validate(['min' => $min, 'max' => $max], [
            'min' => [['numeric', 'Enter a number from 0 to 2,000'], ['between:0,2000', 'Enter a number from 0 to 2,000']],
            'max' => [['numeric', 'Enter a number from 0 to 2,000'], ['between:0,2000', 'Enter a number from 0 to 2,000']],
        ]);
        if (!$errors && $min !== '' && $max !== '' && (float) $min > (float) $max) {
            $errors['min'] = 'Min price must be lower than max price';
        }

        $books = [];
        $total = 0;
        if (!$errors) {
            $books = Book::search($q, ['conditions' => $conditions, 'min' => $min, 'max' => $max, 'page' => $page], $total);
        }

        $looksLikeCode = (bool) preg_match('/^\s*[A-Za-z]{2,5}\s?\d{2,4}[A-Za-z]?\s*$/', $q);
        $this->render('search/results', [
            'title' => $q !== '' ? 'Search: ' . $q : 'All books',
            'q' => $q,
            'conditions' => $conditions,
            'min' => $min,
            'max' => $max,
            'books' => $books,
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / Book::PER_PAGE)),
            'errors' => $errors,
            'user' => $this->session->user(),
            'wishParam' => $looksLikeCode ? 'course_code=' . rawurlencode(Book::normalizeCourseCode($q)) : 'title=' . rawurlencode($q),
        ]);
    }
}
