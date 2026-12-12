<?php
namespace App\Controllers;

use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Models\Admin;
use App\Models\Student;
use App\Models\User;
use App\Services\NotificationService;

abstract class Controller
{
    protected View $view;
    protected Session $session;

    public function __construct()
    {
        $this->view = new View();
        $this->session = session();
    }

    protected function render(string $template, array $data = []): void
    {
        $this->view->render($template, $data);
    }

    protected function redirect(string $url): never
    {
        header('Location: ' . (preg_match('#^https?://#', $url) ? $url : url($url)));
        exit;
    }

    /** Guests go to the login page and come back afterwards (spec §8). */
    protected function requireLogin(): void
    {
        if ($this->session->user() === null) {
            $return = Router::pathFromUri($_SERVER['REQUEST_URI'] ?? '/');
            $query = $_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
            $this->session->flash('info', 'Log in to continue.');
            $this->redirect('/login?return=' . rawurlencode($return . $query));
        }
    }

    /** REQ-4: checked on the server, not only by hiding buttons. */
    protected function requireRole(string $role): void
    {
        $this->requireLogin();
        if ($this->session->user()->role !== $role) {
            Router::abort(403);
            exit;
        }
    }

    protected function currentUser(): User
    {
        return $this->session->user();
    }

    protected function student(): Student
    {
        $this->requireRole('student');
        return $this->session->user();
    }

    protected function admin(): Admin
    {
        $this->requireRole('admin');
        return $this->session->user();
    }

    protected function notify(string $event, array $data): void
    {
        NotificationService::shared()->notify($event, $data);
    }

    protected function notFound(): never
    {
        Router::abort(404);
        exit;
    }

    protected function forbidden(): never
    {
        Router::abort(403);
        exit;
    }

    /** Redirect back to a form with its old input and field errors. */
    protected function backWithErrors(string $url, array $old, array $errors, ?string $flash = null): never
    {
        unset($old['_csrf'], $old['password'], $old['password_confirm'], $old['old_password']);
        $this->session->keepForm($old, $errors);
        if ($flash) {
            $this->session->flash('error', $flash);
        }
        $this->redirect($url);
    }

    /**
     * rules: ['field' => [['required', 'Message'], ['max:200', 'Message'], ...]]
     * Supported: required, min:n, max:n (length), email, regex:/../, numeric,
     * between:a,b (number), in:a,b,c, same:otherField.
     * Returns ['field' => 'first failing message'].
     */
    protected function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? '';
            $value = is_string($value) ? trim($value) : $value;
            foreach ($fieldRules as [$rule, $message]) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $empty = $value === '' || $value === null || $value === [];
                if ($name !== 'required' && $empty) {
                    continue; // optional fields only checked when filled in
                }
                $ok = match ($name) {
                    'required' => !$empty,
                    'min' => mb_strlen((string) $value) >= (int) $arg,
                    'max' => mb_strlen((string) $value) <= (int) $arg,
                    'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
                    'regex' => preg_match($arg, (string) $value) === 1,
                    'numeric' => is_numeric($value),
                    'between' => is_numeric($value) && (float) $value >= (float) explode(',', $arg)[0] && (float) $value <= (float) explode(',', $arg)[1],
                    'in' => in_array($value, explode(',', $arg), true),
                    'same' => $value === ($data[$arg] ?? null),
                    default => true,
                };
                if (!$ok) {
                    $errors[$field] = $message;
                    break;
                }
            }
        }
        return $errors;
    }

    protected function input(string $key, $default = '')
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    /** Safe local return URL (no open redirects). */
    protected function safeReturn(?string $return, string $fallback): string
    {
        if ($return && str_starts_with($return, '/') && !str_starts_with($return, '//')) {
            return $return;
        }
        return $fallback;
    }
}
