<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Session;
use App\Core\View;
use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;

Session::start();

$dispatcher = simpleDispatcher(function (RouteCollector $r) {
    $r->addRoute('GET', '/', ['App\Controllers\HomeController', 'home']);
    $r->addRoute('GET', '/privacy', ['App\Controllers\HomeController', 'privacy']);

    $r->addRoute('GET', '/login', ['App\Controllers\AuthController', 'showLogin']);
    $r->addRoute('POST', '/login', ['App\Controllers\AuthController', 'login']);
    $r->addRoute('GET', '/register', ['App\Controllers\AuthController', 'showRegister']);
    $r->addRoute('POST', '/register', ['App\Controllers\AuthController', 'register']);
    $r->addRoute('POST', '/logout', ['App\Controllers\AuthController', 'logout']);

    $r->addRoute('GET', '/dashboard', ['App\Controllers\HomeController', 'dashboard']);

    $r->addRoute('GET', '/transactions', ['App\Controllers\TransactionController', 'index']);
    $r->addRoute('GET', '/transactions/export', ['App\Controllers\TransactionController', 'export']);
    $r->addRoute('GET', '/transactions/{id:\d+}/receipt', ['App\Controllers\TransactionController', 'receipt']);
    $r->addRoute('GET', '/transactions/create', ['App\Controllers\TransactionController', 'create']);
    $r->addRoute('POST', '/transactions', ['App\Controllers\TransactionController', 'store']);
    $r->addRoute('GET', '/transactions/{id:\d+}/edit', ['App\Controllers\TransactionController', 'edit']);
    $r->addRoute('POST', '/transactions/{id:\d+}/update', ['App\Controllers\TransactionController', 'update']);
    $r->addRoute('POST', '/transactions/{id:\d+}/delete', ['App\Controllers\TransactionController', 'delete']);

    $r->addRoute('GET', '/budgets', ['App\Controllers\BudgetController', 'index']);
    $r->addRoute('POST', '/budgets', ['App\Controllers\BudgetController', 'store']);
    $r->addRoute('POST', '/budgets/{id:\d+}/delete', ['App\Controllers\BudgetController', 'delete']);

    $r->addRoute('GET', '/recurring', ['App\Controllers\RecurringController', 'index']);
    $r->addRoute('GET', '/recurring/create', ['App\Controllers\RecurringController', 'create']);
    $r->addRoute('POST', '/recurring', ['App\Controllers\RecurringController', 'store']);
    $r->addRoute('GET', '/recurring/{id:\d+}/edit', ['App\Controllers\RecurringController', 'edit']);
    $r->addRoute('POST', '/recurring/{id:\d+}/update', ['App\Controllers\RecurringController', 'update']);
    $r->addRoute('POST', '/recurring/{id:\d+}/delete', ['App\Controllers\RecurringController', 'delete']);

    $r->addRoute('GET', '/categories',['App\Controllers\CategoryController', 'index']);
    $r->addRoute('GET', '/categories/create', ['App\Controllers\CategoryController', 'create']);
    $r->addRoute('POST', '/categories', ['App\Controllers\CategoryController', 'store']);
    $r->addRoute('GET', '/categories/{id:\d+}/edit', ['App\Controllers\CategoryController', 'edit']);
    $r->addRoute('POST', '/categories/{id:\d+}/update', ['App\Controllers\CategoryController', 'update']);
    $r->addRoute('POST', '/categories/{id:\d+}/delete', ['App\Controllers\CategoryController', 'delete']);

    $r->addRoute('GET', '/api/transactions', ['App\Controllers\Api\TransactionApiController', 'index']);
    $r->addRoute('POST', '/api/transactions', ['App\Controllers\Api\TransactionApiController', 'store']);
    $r->addRoute('GET', '/api/transactions/{id:\d+}', ['App\Controllers\Api\TransactionApiController', 'show']);
    $r->addRoute('PUT', '/api/transactions/{id:\d+}', ['App\Controllers\Api\TransactionApiController', 'update']);
    $r->addRoute('DELETE', '/api/transactions/{id:\d+}', ['App\Controllers\Api\TransactionApiController', 'delete']);
    $r->addRoute('GET', '/api/categories', ['App\Controllers\Api\CategoryApiController', 'index']);
    $r->addRoute('GET', '/api/budgets', ['App\Controllers\Api\BudgetApiController', 'index']);
    $r->addRoute('GET', '/api/stats/categories', ['App\Controllers\Api\StatsApiController', 'categories']);
    $r->addRoute('GET', '/api/stats/monthly', ['App\Controllers\Api\StatsApiController', 'monthly']);

    $r->addRoute('GET', '/admin', ['App\Controllers\AdminController', 'index']);
});

$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = strtok($_SERVER['REQUEST_URI'], '?');
$routeInfo = $dispatcher->dispatch($httpMethod, $uri);

// api urls get their errors as json, pages get an error page
$showError = function (int $status, string $message, string $view) use ($uri) {
    if (str_starts_with($uri, '/api/')) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => $message]);
        return;
    }
    View::render($view, ['title' => $message], $status);
};

switch ($routeInfo[0]) {
    case FastRoute\Dispatcher::NOT_FOUND:
        $showError(404, 'Page not found', 'errors/404');
        break;
    case FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
        header('Allow: ' . implode(', ', $routeInfo[1]));
        $showError(405, 'Method not allowed', 'errors/405');
        break;
    case FastRoute\Dispatcher::FOUND:
        [$class, $method] = $routeInfo[1];
        try {
            $controller = new $class();
            $controller->$method($routeInfo[2]);
        } catch (Throwable $e) {
            // details go to the log (docker-compose logs php), not to the visitor
            error_log((string) $e);
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            $showError(500, 'Something went wrong', 'errors/500');
        }
        break;
}
