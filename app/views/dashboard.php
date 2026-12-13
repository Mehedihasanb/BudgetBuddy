<?php

use App\Core\View;

// given by the controller
/** @var \App\Models\User $user */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Hi, <?= View::e($user->name) ?></h1>
    <a href="/transactions/create" class="btn btn-primary">+ Add transaction</a>
</div>

<noscript>
    <div class="alert alert-warning">
        The dashboard needs JavaScript. You can still use the other pages, for example
        <a href="/transactions">Transactions</a>.
    </div>
</noscript>

<div class="d-flex align-items-center gap-2 mb-3" role="group" aria-label="Choose month">
    <button type="button" id="previous-month" class="btn btn-outline-secondary btn-sm">
        <span aria-hidden="true">&larr;</span> <span class="visually-hidden">Previous month</span>
    </button>
    <h2 class="h5 mb-0 px-2" id="month-name" aria-live="polite"><?= date('M Y') ?></h2>
    <button type="button" id="next-month" class="btn btn-outline-secondary btn-sm" disabled>
        <span aria-hidden="true">&rarr;</span> <span class="visually-hidden">Next month</span>
    </button>
</div>

<div id="dashboard-error" class="alert alert-danger d-none" role="alert"></div>

<div id="dashboard" data-month="<?= date('Y-m') ?>">
    <div class="row g-3 mb-4">
        <?php foreach (['income' => 'Income', 'expense' => 'Expenses', 'balance' => 'Balance'] as $key => $label): ?>
            <div class="col-sm-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted small mb-1"><?= $label ?></p>
                        <p class="h4 mb-0" id="total-<?= $key ?>">&ndash;</p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h5">Spending per category</h3>
                    <p id="category-empty" class="text-muted d-none">No expenses in this month.</p>
                    <div id="category-content">
                        <div class="position-relative">
                            <canvas id="category-chart" role="img"
                                    aria-label="Bar chart of spending per category. The numbers are in the table below."></canvas>
                        </div>
                        <details class="mt-2">
                            <summary class="small">Show as table</summary>
                            <table class="table table-sm small mb-0">
                                <thead>
                                    <tr><th scope="col">Category</th><th scope="col" class="text-end">Spent</th></tr>
                                </thead>
                                <tbody id="category-table"></tbody>
                            </table>
                        </details>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h5">Income and expenses, last 6 months</h3>
                    <div class="position-relative" style="height: 260px">
                        <canvas id="monthly-chart" role="img"
                                aria-label="Bar chart of income and expenses per month. The numbers are in the table below."></canvas>
                    </div>
                    <details class="mt-2">
                        <summary class="small">Show as table</summary>
                        <table class="table table-sm small mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Month</th>
                                    <th scope="col" class="text-end">Income</th>
                                    <th scope="col" class="text-end">Expenses</th>
                                </tr>
                            </thead>
                            <tbody id="monthly-table"></tbody>
                        </table>
                    </details>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h3 class="h5">Budgets</h3>
                        <a href="/budgets" class="small">All budgets</a>
                    </div>
                    <div id="budget-list"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h3 class="h5">Latest transactions</h3>
                        <a href="/transactions" class="small">All transactions</a>
                    </div>
                    <ul id="latest" class="list-group list-group-flush"></ul>
                </div>
            </div>
        </div>
    </div>
</div>
