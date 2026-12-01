<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;

class HomeController
{
    public function home(): void
    {
        if (Auth::check()) {
            header('Location: /dashboard');
            exit;
        }
        View::render('home', ['title' => 'Home']);
    }

    public function dashboard(): void
    {
        Auth::requireLogin();
        View::render('dashboard', ['title' => 'Dashboard', 'user' => Auth::user()]);
    }

    public function privacy(): void
    {
        View::render('privacy', ['title' => 'Privacy statement']);
    }
}
