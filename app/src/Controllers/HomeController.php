<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Services\RecurringService;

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
        (new RecurringService())->generateForUser(Auth::user()->id);

        // the numbers are loaded from the API by dashboard.js
        View::render('dashboard', [
            'title' => 'Dashboard',
            'user' => Auth::user(),
            'scripts' => [
                'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js',
            ],
            'modules' => ['/js/dashboard.js'],
        ]);
    }

    public function privacy(): void
    {
        View::render('privacy', ['title' => 'Privacy statement']);
    }
}
