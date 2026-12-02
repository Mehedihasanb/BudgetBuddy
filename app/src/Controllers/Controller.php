<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    protected function checkCsrf(): void
    {
        if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
            View::render('errors/419', ['title' => 'Page expired'], 419);
            exit;
        }
    }

    protected function notFound(): void
    {
        View::render('errors/404', ['title' => 'Page not found'], 404);
        exit;
    }

    /**
     * Goes back to a form with the validation errors and the input that was sent.
     */
    protected function backWithErrors(string $url, array $errors, array $input): void
    {
        Session::set('errors', $errors);
        Session::setOld($input);
        $this->redirect($url);
    }

    /**
     * Gets the validation errors from the session (and removes them).
     */
    protected function takeErrors(): array
    {
        $errors = Session::get('errors', []);
        Session::remove('errors');
        return $errors;
    }
}
