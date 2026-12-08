<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\RecurringService;

class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function showLogin(): void
    {
        Auth::requireGuest();
        View::render('auth/login', ['title' => 'Log in']);
        Session::clearOld();
    }

    public function login(): void
    {
        Auth::requireGuest();
        $this->checkCsrf();

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $user = $this->authService->attempt($email, $password);

        if ($user === null) {
            Session::setOld(['email' => $email]);
            Session::flash('danger', 'The email or password is incorrect.');
            $this->redirect('/login');
        }

        if ($user->isBlocked) {
            Session::flash('danger', 'Your account has been blocked. Please contact the administrator.');
            $this->redirect('/login');
        }

        Auth::login($user);
        (new RecurringService())->generateForUser($user->id);
        Session::flash('success', "Welcome back, {$user->name}!");
        $this->redirect($user->isAdmin() ? '/admin' : '/dashboard');
    }

    public function showRegister(): void
    {
        Auth::requireGuest();
        View::render('auth/register', [
            'title' => 'Create an account',
            'errors' => $this->takeErrors(),
        ]);
        Session::clearOld();
    }

    public function register(): void
    {
        Auth::requireGuest();
        $this->checkCsrf();

        $errors = $this->authService->validateRegistration($_POST);

        if (!empty($errors)) {
            // passwords are not put back in the form
            $this->backWithErrors('/register', $errors, [
                'name' => $_POST['name'] ?? '',
                'email' => $_POST['email'] ?? '',
            ]);
        }

        $user = $this->authService->register($_POST['name'], $_POST['email'], $_POST['password']);

        Auth::login($user);
        Session::flash('success', 'Your account has been created.');
        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        $this->checkCsrf();
        Auth::logout();

        // fresh session, only used to show the logged out message
        Session::start();
        session_regenerate_id(true);
        Session::flash('success', 'You have been logged out.');
        $this->redirect('/login');
    }

}
