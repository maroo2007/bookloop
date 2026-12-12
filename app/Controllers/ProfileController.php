<?php
namespace App\Controllers;

class ProfileController extends Controller
{
    public function show(): void
    {
        $student = $this->student();
        $form = $this->session->takeForm();
        $this->render('profile/show', [
            'title' => 'My profile',
            'user' => $student,
            'rating' => $student->ratingSummary(),
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    /** REQ-5: name and phone. */
    public function update(): void
    {
        $student = $this->student();
        $data = [
            'name' => $this->input('name'),
            'phone' => preg_replace('/[\s-]+/', '', $this->input('phone')),
        ];
        $errors = $this->validate($data, [
            'name' => [['required', 'Enter your name'], ['min:2', 'Enter your name'], ['max:100', 'Enter your name']],
            'phone' => [['required', 'Enter a valid phone number'], ['regex:/^01[0125][0-9]{8}$/', 'Enter a valid phone number']],
        ]);
        if ($errors) {
            $this->backWithErrors('/profile', $data, $errors);
        }
        $student->updateProfile($data['name'], $data['phone']);
        $this->session->flash('success', 'Your details are saved.');
        $this->redirect('/profile');
    }

    /** REQ-5: old password required. */
    public function changePassword(): void
    {
        $student = $this->student();
        $data = [
            'old_password' => (string) ($_POST['old_password'] ?? ''),
            'new_password' => (string) ($_POST['new_password'] ?? ''),
            'new_password_confirm' => (string) ($_POST['new_password_confirm'] ?? ''),
        ];
        $errors = $this->validate($data, [
            'old_password' => [['required', 'Old password is wrong']],
            'new_password' => [['required', 'At least 8 characters'], ['min:8', 'At least 8 characters']],
            'new_password_confirm' => [['same:new_password', "Passwords don't match"]],
        ]);
        if (!$errors && !$student->changePassword($data['old_password'], $data['new_password'])) {
            $errors['old_password'] = 'Old password is wrong';
        }
        if ($errors) {
            $this->backWithErrors('/profile#password', [], $errors);
        }
        $this->session->flash('success', 'Password changed.');
        $this->redirect('/profile');
    }

    /** NFR-14, Law 151: confirm with password, refused with active holds. */
    public function deleteAccount(): void
    {
        $student = $this->student();
        $password = (string) ($_POST['password'] ?? '');
        if (!password_verify($password, $student->passwordHash)) {
            $this->backWithErrors('/profile#delete', [], ['delete_password' => 'Wrong password'], 'Your account was not deleted: wrong password.');
        }
        if ($student->hasActiveHold()) {
            $this->session->flash('error', 'Cancel or finish your active holds first');
            $this->redirect('/profile');
        }
        $student->deleteAccount();
        $this->session->logout();
        $this->session->flash('success', 'Your account and personal data are deleted.');
        $this->redirect('/');
    }
}
