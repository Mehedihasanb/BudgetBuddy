<?php

namespace App\Core;

use App\Models\User;
use App\Repositories\UserRepository;

class Auth
{
    private static ?User $user = null;

    public static function login(User $user): void
    {
        // new session id after login to prevent session fixation
        session_regenerate_id(true);
        Session::set('user_id', $user->id);
        self::$user = $user;
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::destroy();
    }

    public static function user(): ?User
    {
        if (self::$user === null && Session::get('user_id')) {
            $user = (new UserRepository())->findById((int) Session::get('user_id'));

            // log out users that were deleted or blocked in the meantime
            if ($user === null || $user->isBlocked) {
                Session::remove('user_id');
                return null;
            }
            self::$user = $user;
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return self::check() && self::user()->isAdmin();
    }

    /**
     * Sends guests to the login page. Use at the start of controller methods.
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            Session::flash('warning', 'Please log in first.');
            header('Location: /login');
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();

        if (!self::isAdmin()) {
            View::render('errors/403', ['title' => 'Access denied'], 403);
            exit;
        }
    }

    public static function requireGuest(): void
    {
        if (self::check()) {
            header('Location: /dashboard');
            exit;
        }
    }
}
