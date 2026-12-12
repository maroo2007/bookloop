<?php
/**
 * Front Controller: every request enters here (spec §4.1).
 * Starts the session, loads config, attaches the observers, registers routes and dispatches.
 */

// PHP built-in server: serve real files (css, js, images) directly.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

$root = dirname(__DIR__);

if (!is_file($root . '/config/config.php')) {
    http_response_code(500);
    exit('Copy config/config.example.php to config/config.php and fill in your database details.');
}
require $root . '/config/config.php';
require $root . '/vendor/autoload.php';

use App\Core\Router;
use App\Services\NotificationService;
use App\Services\UserNotifier;
use App\Services\WishMatcher;

ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e) {
    error_log('BookLoop: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (APP_DEBUG) {
        http_response_code(500);
        echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
        return;
    }
    if (!headers_sent()) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        try {
            Router::abort(500);
        } catch (Throwable $inner) {
            http_response_code(500);
            echo 'Something went wrong';
        }
    }
});

// Session, idle timeout (NFR-7) and blocked users (REQ-34) ---------------
$session = session();
$session->start();

$method = $_SERVER['REQUEST_METHOD'];
$path = Router::pathFromUri($_SERVER['REQUEST_URI']);

if ($session->isExpired()) {
    $session->logout();
    $session->flash('error', 'Your session expired, please log in again');
    if ($path !== '/login') {
        header('Location: ' . url('/login?return=' . rawurlencode($path)));
        exit;
    }
}
$user = $session->user();
if ($user && $user->isBlocked()) {
    $session->logout();
    $session->flash('error', 'Your account is blocked');
    header('Location: ' . url('/login'));
    exit;
}
$session->touch();

// POST safety: oversized uploads and CSRF -------------------------------
if ($method === 'POST') {
    $back = $_SERVER['HTTP_REFERER'] ?? url('/');
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $session->flash('error', 'Max 2 MB per photo');
        header('Location: ' . $back);
        exit;
    }
    if (!$session->checkCsrf($_POST['_csrf'] ?? null)) {
        $session->flash('error', 'This form expired. Please try again.');
        header('Location: ' . $back);
        exit;
    }
}

// Observer pattern: attach once --------------------------------------------
$notifications = NotificationService::shared();
$notifications->attach(new UserNotifier());
$notifications->attach(new WishMatcher());

// Routes --------------------------------------------------------------------
$router = new Router();

// Search and browse (module 3)
$router->get('/', 'SearchController@index');
$router->get('/search', 'SearchController@search');

// Accounts (module 1)
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->post('/logout', 'AuthController@logout');
$router->get('/profile', 'ProfileController@show');
$router->post('/profile', 'ProfileController@update');
$router->post('/profile/password', 'ProfileController@changePassword');
$router->post('/profile/delete', 'ProfileController@deleteAccount');

// Book listings (module 2)
$router->get('/books/new', 'BookController@create');
$router->post('/books/suggest-price', 'BookController@suggestPrice');
$router->post('/books', 'BookController@store');
$router->get('/books/{id}', 'BookController@show');
$router->get('/books/{id}/edit', 'BookController@edit');
$router->post('/books/{id}', 'BookController@update');
$router->post('/books/{id}/delete', 'BookController@destroy');
$router->get('/my/listings', 'BookController@myListings');

// Holds and pickups (module 4)
$router->post('/books/{id}/hold', 'HoldController@store');
$router->post('/holds/{id}/reschedule', 'HoldController@reschedule');
$router->post('/holds/{id}/cancel', 'HoldController@cancel');
$router->get('/my/holds', 'HoldController@myHolds');

// Sales, passport and ratings (module 5) + PDFs (module 8)
$router->post('/holds/{id}/confirm', 'SaleController@confirm');
$router->post('/sales/{id}/rate', 'SaleController@rate');
$router->get('/sales/{id}/receipt', 'SaleController@receipt');
$router->get('/books/{id}/passport', 'SaleController@passport');
$router->get('/my/orders', 'SaleController@myOrdersAndSales');

// Wish wall (module 6)
$router->get('/wishes', 'WishController@index');
$router->post('/wishes', 'WishController@store');
$router->post('/wishes/{id}/delete', 'WishController@destroy');

// Notifications (module 7)
$router->get('/notifications', 'NotificationController@index');
$router->post('/notifications/read', 'NotificationController@markAllRead');

// Administration (module 9)
$router->get('/admin', 'AdminController@dashboard');
$router->get('/admin/users', 'AdminController@users');
$router->get('/admin/users/{id}', 'AdminController@viewUser');
$router->post('/admin/users/{id}/block', 'AdminController@block');
$router->post('/admin/users/{id}/delete', 'AdminController@deleteUser');
$router->post('/admin/books/{id}/remove', 'AdminController@removeListing');
$router->get('/admin/pickup-points', 'AdminController@pickupPoints');
$router->post('/admin/pickup-points', 'AdminController@savePickupPoint');
$router->post('/admin/pickup-points/{id}/delete', 'AdminController@deletePickupPoint');
$router->get('/admin/sales', 'AdminController@sales');
$router->get('/admin/reports', 'ReportController@monthlyForm');
$router->post('/admin/reports', 'ReportController@monthly');

// Web cron (hosts without cron jobs): run cron.php at most every 5 minutes, after the
// page has been sent, so the visitor never waits for it.
if (defined('WEB_CRON') && WEB_CRON) {
    $stamp = $root . '/storage/cron.last';
    if (!is_file($stamp) || filemtime($stamp) < time() - 300) {
        @touch($stamp);
        register_shutdown_function(function () use ($root) {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            define('BOOKLOOP_WEB_CRON', true);
            try {
                require $root . '/cron.php';
            } catch (Throwable $e) {
                error_log('BookLoop web cron: ' . $e->getMessage());
            }
        });
    }
}

$router->dispatch($method, $_SERVER['REQUEST_URI']);
