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

    $r->addRoute('GET', '/admin', ['App\Controllers\AdminController', 'index']);
});

$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = strtok($_SERVER['REQUEST_URI'], '?');
$routeInfo = $dispatcher->dispatch($httpMethod, $uri);

switch ($routeInfo[0]) {
    case FastRoute\Dispatcher::NOT_FOUND:
        View::render('errors/404', ['title' => 'Page not found'], 404);
        break;
    case FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
        http_response_code(405);
        echo 'Method Not Allowed';
        break;
    case FastRoute\Dispatcher::FOUND:
        [$class, $method] = $routeInfo[1];
        $controller = new $class();
        $controller->$method($routeInfo[2]);
        break;
}
