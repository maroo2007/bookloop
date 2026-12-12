<?php
namespace App\Core;

use App\Models\User;

/**
 * Login state, 30-minute idle timeout (NFR-7), flash messages and the CSRF token.
 */
class Session
{
    public const IDLE_LIMIT = 1800; // 30 minutes

    private ?User $cachedUser = null;
    private bool $userLoaded = false;

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('bookloop_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public function login(User $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
        $_SESSION['last_activity'] = time();
        $this->cachedUser = $user;
        $this->userLoaded = true;
    }

    public function logout(): void
    {
        $flash = $_SESSION['flash'] ?? [];
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = $flash; // keep messages set just before logging out
        $this->cachedUser = null;
        $this->userLoaded = true;
    }

    public function user(): ?User
    {
        if (!$this->userLoaded) {
            $this->userLoaded = true;
            $id = $_SESSION['user_id'] ?? null;
            $this->cachedUser = $id ? User::find((int) $id) : null;
        }
        return $this->cachedUser;
    }

    /** True when a logged-in user has been idle for more than 30 minutes. */
    public function isExpired(): bool
    {
        if (empty($_SESSION['user_id'])) {
            return false;
        }
        $last = $_SESSION['last_activity'] ?? time();
        return (time() - $last) > self::IDLE_LIMIT;
    }

    public function touch(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $_SESSION['last_activity'] = time();
        }
    }

    // Flash messages ----------------------------------------------------

    public function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    public function takeFlashes(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }

    /** Keep old input and field errors for the next page after a redirect. */
    public function keepForm(array $old, array $errors): void
    {
        $_SESSION['old'] = $old;
        $_SESSION['errors'] = $errors;
    }

    public function takeForm(): array
    {
        $form = ['old' => $_SESSION['old'] ?? [], 'errors' => $_SESSION['errors'] ?? []];
        unset($_SESSION['old'], $_SESSION['errors']);
        return $form;
    }

    // CSRF ----------------------------------------------------------------

    public function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public function checkCsrf(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }
}
