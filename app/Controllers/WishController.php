<?php
namespace App\Controllers;

use App\Models\Wish;

class WishController extends Controller
{
    /** P14 */
    public function index(): void
    {
        $student = $this->student();
        $form = $this->session->takeForm();
        $old = $form['old'] ?: [
            'title' => $this->input('title'),
            'course_code' => $this->input('course_code'),
        ];
        $this->render('wishes/index', [
            'title' => 'Wish wall',
            'wishes' => $student->getWishes(),
            'old' => $old,
            'errors' => $form['errors'],
        ]);
    }

    /** REQ-24 */
    public function store(): void
    {
        $student = $this->student();
        $data = ['title' => $this->input('title'), 'course_code' => $this->input('course_code')];
        $errors = [];
        if ($data['title'] === '' && $data['course_code'] === '') {
            $errors['title'] = 'Enter a title or a course code';
        }
        $errors += $this->validate($data, [
            'title' => [['max:200', 'Max 200 characters']],
            'course_code' => [['regex:/^[A-Za-z0-9 ]{1,20}$/', 'Enter a course code like CS201']],
        ]);
        if ($errors) {
            $this->backWithErrors('/wishes', $data, $errors);
        }
        $wish = $student->postWish($data['title'], $data['course_code']);
        $this->session->flash('success', 'Wish posted: ' . $wish->label() . ". We'll tell you when it's listed.");
        $this->redirect('/wishes');
    }

    /** REQ-26 */
    public function destroy(int $id): void
    {
        $student = $this->student();
        $wish = Wish::find($id);
        if (!$wish || $wish->studentId !== $student->id) {
            $this->forbidden();
        }
        $student->deleteWish($wish);
        $this->session->flash('success', 'Wish deleted');
        $this->redirect('/wishes');
    }
}
