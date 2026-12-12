<?php
namespace App\Core;

/**
 * Maps METHOD + path to "Controller@action". Supports {id} segments.
 */
class Router
{
    private array $routes = [];

    public function get(string $path, string $action): void
    {
        $this->routes['GET'][$path] = $action;
    }

    public function post(string $path, string $action): void
    {
        $this->routes['POST'][$path] = $action;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = self::pathFromUri($uri);

        foreach ($this->routes[$method] ?? [] as $route => $action) {
            $pattern = '#^' . preg_replace('#\{id\}#', '(\d+)', $route) . '$#';
            if (preg_match($pattern, $path, $m)) {
                array_shift($m);
                [$class, $methodName] = explode('@', $action);
                $fqcn = 'App\\Controllers\\' . $class;
                $controller = new $fqcn();
                $controller->$methodName(...array_map('intval', $m));
                return;
            }
        }

        self::abort(404);
    }

    /** Request path relative to BASE_URL (works in a sub-folder under XAMPP). */
    public static function pathFromUri(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = rtrim(parse_url(BASE_URL, PHP_URL_PATH) ?? '', '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        return $path === '/index.php' ? '/' : $path;
    }

    public static function abort(int $code): void
    {
        http_response_code($code);
        $view = new View();
        $view->render('errors/' . $code, ['title' => [403 => 'No access', 404 => 'Page not found', 500 => 'Something went wrong'][$code] ?? 'Error']);
    }
}
