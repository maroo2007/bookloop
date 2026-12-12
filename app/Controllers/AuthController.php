<?php
namespace App\Controllers;

use App\Models\Student;
use App\Models\User;

class AuthController extends Controller
{
    private function redirectIfLoggedIn(): void
    {
        $user = $this->session->user();
        if ($user) {
            $this->redirect($user->isAdmin() ? '/admin' : '/');
        }
    }

    public function showLogin(): void
    {
        $this->redirectIfLoggedIn();
        $form = $this->session->takeForm();
        $this->render('auth/login', [
            'title' => 'Log in',
            'old' => $form['old'],
            'errors' => $form['errors'],
            'return' => $this->input('return'),
        ]);
    }

    /** UC-2, REQ-3, REQ-34 */
    public function login(): void
    {
        $this->redirectIfLoggedIn();
        $email = $this->input('email');
        $password = (string) ($_POST['password'] ?? '');
        $return = $this->input('return');
        $back = '/login' . ($return ? '?return=' . rawurlencode($return) : '');

        $user = $email !== '' ? User::findByEmail($email) : null;
        if (!$user || !$user->login($email, $password)) {
            $this->backWithErrors($back, ['email' => $email], [], 'Wrong email or password');
        }
        if ($user->isBlocked()) {
            $this->backWithErrors($back, ['email' => $email], [], 'Your account is blocked');
        }

        $this->session->login($user);
        if ($user->isAdmin()) {
            $this->redirect('/admin');
        }
        $this->redirect($this->safeReturn($return, '/'));
    }

    public function showRegister(): void
    {
        $this->redirectIfLoggedIn();
        $form = $this->session->takeForm();
        $this->render('auth/register', [
            'title' => 'Register',
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    /** UC-1, REQ-1, REQ-2 */
    public function register(): void
    {
        $this->redirectIfLoggedIn();
        $data = [
            'name' => $this->input('name'),
            'email' => mb_strtolower($this->input('email')),
            'phone' => preg_replace('/[\s-]+/', '', $this->input('phone')),
            'password' => (string) ($_POST['password'] ?? ''),
            'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
        ];
        $domain = '@' . mb_strtolower(UNIVERSITY_EMAIL_DOMAIN);
        $domainMsg = 'Use your university email (…' . $domain . ')';

        $errors = $this->validate($data, [
            'name' => [['required', 'Enter your name'], ['min:2', 'Enter your name'], ['max:100', 'Enter your name']],
            'email' => [['required', $domainMsg], ['email', $domainMsg], ['max:150', $domainMsg]],
            'phone' => [['required', 'Enter a valid phone number'], ['regex:/^01[0125][0-9]{8}$/', 'Enter a valid phone number']],
            'password' => [['required', 'At least 8 characters'], ['min:8', 'At least 8 characters']],
            'password_confirm' => [['required', "Passwords don't match"], ['same:password', "Passwords don't match"]],
        ]);
        if (!isset($errors['email'])) {
            if (!str_ends_with($data['email'], $domain)) {
                $errors['email'] = $domainMsg;
            } elseif (User::findByEmail($data['email'])) {
                $errors['email'] = 'This email is already registered';
            }
        }
        if ($errors) {
            $this->backWithErrors('/register', $data, $errors);
        }

        $student = Student::register($data['name'], $data['email'], $data['phone'], $data['password']);
        $this->session->login($student);
        $this->session->flash('success', 'Welcome to BookLoop, ' . $student->name);
        $this->redirect('/');
    }

    public function logout(): void
    {
        $user = $this->session->user();
        if ($user) {
            $user->logout();
        }
        $this->session->flash('success', 'You are logged out.');
        $this->redirect('/');
    }
}
