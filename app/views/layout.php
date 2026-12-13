<?php

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;

// given by View::render()
/** @var string $content */

$currentUser = Auth::user();
$path = strtok($_SERVER['REQUEST_URI'], '?');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($currentUser): ?>
        <meta name="csrf-token" content="<?= Csrf::token() ?>">
    <?php endif; ?>
    <title><?= View::e($title ?? 'BudgetBuddy') ?> - BudgetBuddy</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">
    <a href="#main" class="visually-hidden-focusable btn btn-primary position-absolute m-2">Skip to content</a>

    <nav class="navbar navbar-expand-md navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/">BudgetBuddy</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    <?php if ($currentUser): ?>
                        <?php foreach (['/dashboard' => 'Dashboard', '/transactions' => 'Transactions', '/budgets' => 'Budgets', '/recurring' => 'Recurring', '/categories' => 'Categories'] as $url => $label): ?>
                            <?php $active = str_starts_with($path, $url); ?>
                            <li class="nav-item">
                                <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= $url ?>"
                                   <?= $active ? 'aria-current="page"' : '' ?>><?= $label ?></a>
                            </li>
                        <?php endforeach; ?>
                        <?php if ($currentUser->isAdmin()): ?>
                            <li class="nav-item">
                                <a class="nav-link<?= $path === '/admin' ? ' active' : '' ?>" href="/admin"
                                   <?= $path === '/admin' ? 'aria-current="page"' : '' ?>>Admin</a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav align-items-md-center">
                    <?php if ($currentUser): ?>
                        <li class="nav-item">
                            <span class="navbar-text me-3"><?= View::e($currentUser->name) ?></span>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="/logout" class="d-inline">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-outline-light btn-sm">Log out</button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="/login">Log in</a></li>
                        <li class="nav-item"><a class="btn btn-primary btn-sm ms-md-2" href="/register">Sign up</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <main id="main" class="container py-4 flex-grow-1">
        <?php foreach (Session::getFlashes() as $flash): ?>
            <div class="alert alert-<?= View::e($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= View::e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>

    <footer class="border-top bg-white py-3">
        <div class="container d-flex justify-content-between small text-muted">
            <span>&copy; <?= date('Y') ?> BudgetBuddy</span>
            <a href="/privacy" class="text-muted">Privacy statement</a>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php foreach ($scripts ?? [] as $src): ?>
        <script src="<?= View::e($src) ?>"></script>
    <?php endforeach; ?>
    <?php foreach ($modules ?? [] as $src): ?>
        <script type="module" src="<?= View::e($src) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
