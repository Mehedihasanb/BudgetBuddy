<?php

use App\Core\Csrf;
use App\Core\View;

// given by the controller
/** @var string $month */
/** @var \App\Models\Transaction[] $transactions */
/** @var array $totals */
/** @var array $categories */

$current = new DateTime($month . '-01');
$previous = (clone $current)->modify('-1 month')->format('Y-m');
$next = (clone $current)->modify('+1 month')->format('Y-m');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Transactions</h1>
    <div class="d-flex gap-2">
        <a href="/transactions/export?from=<?= $current->format('Y-m-01') ?>&amp;to=<?= $current->format('Y-m-t') ?>"
           id="export-link" class="btn btn-outline-secondary">Export CSV</a>
        <a href="/transactions/create" class="btn btn-primary">+ Add transaction</a>
    </div>
</div>

<nav class="d-flex align-items-center gap-2 mb-3" aria-label="Choose month">
    <a href="/transactions?month=<?= $previous ?>" class="btn btn-outline-secondary btn-sm">
        <span aria-hidden="true">&larr;</span> <span class="visually-hidden">Previous month</span>
    </a>
    <h2 class="h5 mb-0 px-2"><?= $current->format('F Y') ?></h2>
    <a href="/transactions?month=<?= $next ?>" class="btn btn-outline-secondary btn-sm">
        <span aria-hidden="true">&rarr;</span> <span class="visually-hidden">Next month</span>
    </a>
    <?php if ($month !== date('Y-m')): ?>
        <a href="/transactions" class="btn btn-link btn-sm">This month</a>
    <?php endif; ?>
</nav>

<form id="filters" class="card shadow-sm mb-3 d-none" aria-label="Filter transactions" autocomplete="off" novalidate>
    <div class="card-body">
        <div class="row g-2">
            <div class="col-md-4">
                <label for="q" class="form-label small mb-1">Search</label>
                <input type="search" class="form-control form-control-sm" id="q" name="q" maxlength="255"
                       placeholder="Description">
            </div>
            <div class="col-6 col-md-4">
                <label for="category_id" class="form-label small mb-1">Category</label>
                <select class="form-select form-select-sm" id="category_id" name="category_id">
                    <option value="">All categories</option>
                    <?php foreach (['expense' => 'Expenses', 'income' => 'Income'] as $type => $label): ?>
                        <optgroup label="<?= $label ?>">
                            <?php foreach ($categories[$type] as $category): ?>
                                <option value="<?= $category->id ?>"><?= View::e($category->name) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                    <option value="none">Uncategorised</option>
                </select>
            </div>
            <div class="col-6 col-md-4">
                <label for="type" class="form-label small mb-1">Type</label>
                <select class="form-select form-select-sm" id="type" name="type">
                    <option value="">Income and expenses</option>
                    <option value="income">Income</option>
                    <option value="expense">Expenses</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label for="from" class="form-label small mb-1">From</label>
                <input type="date" class="form-control form-control-sm" id="from" name="from"
                       value="<?= $current->format('Y-m-01') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label for="to" class="form-label small mb-1">To</label>
                <input type="date" class="form-control form-control-sm" id="to" name="to"
                       value="<?= $current->format('Y-m-t') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label for="min" class="form-label small mb-1">Min. amount (€)</label>
                <input type="text" inputmode="decimal" class="form-control form-control-sm" id="min" name="min">
            </div>
            <div class="col-6 col-md-3">
                <label for="max" class="form-label small mb-1">Max. amount (€)</label>
                <input type="text" inputmode="decimal" class="form-control form-control-sm" id="max" name="max">
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <button type="button" id="all-dates" class="btn btn-sm btn-outline-secondary">All dates</button>
            <button type="reset" class="btn btn-sm btn-outline-secondary">Clear filters</button>
            <span id="filter-status" class="small text-muted" role="status" tabindex="-1"></span>
        </div>
        <div id="filter-error" class="text-danger small mt-2 d-none" role="alert"></div>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-success h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Income</p>
                <p class="h4 text-success mb-0" id="total-income"><?= View::money($totals['income']) ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-danger h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Expenses</p>
                <p class="h4 text-danger mb-0" id="total-expense"><?= View::money($totals['expense']) ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Balance</p>
                <p class="h4 mb-0" id="total-balance"><?= View::money($totals['balance']) ?></p>
            </div>
        </div>
    </div>
</div>

<div id="no-transactions" class="alert alert-info<?= empty($transactions) ? '' : ' d-none' ?>">No transactions found.</div>

<div id="transaction-table" class="table-responsive overflow-y-hidden position-relative bg-white rounded shadow-sm<?= empty($transactions) ? ' d-none' : '' ?>">
    <table class="table table-hover align-middle mb-0">
        <caption class="visually-hidden">Transactions</caption>
        <thead class="table-light">
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Description</th>
                <th scope="col">Category</th>
                <th scope="col" class="text-end">Amount</th>
                <th scope="col" class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody id="transaction-rows">
            <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td class="text-nowrap"><?= View::date($transaction->date) ?></td>
                    <td>
                        <?= View::e($transaction->description) ?>
                        <?php if ($transaction->recurringId): ?>
                            <span class="badge text-bg-light border">Recurring</span>
                        <?php endif; ?>
                        <?php if ($transaction->receiptPath): ?>
                            <a href="/transactions/<?= $transaction->id ?>/receipt" target="_blank" rel="noopener"
                               class="badge text-bg-light border text-decoration-none">Receipt<span class="visually-hidden"> of <?= View::e($transaction->description) ?></span></a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($transaction->categoryName): ?>
                            <span class="badge" style="background-color: <?= View::e($transaction->categoryColor) ?>; color: <?= View::textColorFor($transaction->categoryColor) ?>">
                                <?= View::e($transaction->categoryName) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-muted">Uncategorised</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap fw-semibold <?= $transaction->isIncome() ? 'text-success' : 'text-danger' ?>">
                        <?= $transaction->isIncome() ? '+' : '-' ?> <?= View::money($transaction->amount) ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="/transactions/<?= $transaction->id ?>/edit" class="btn btn-sm btn-outline-secondary">
                            Edit<span class="visually-hidden"> <?= View::e($transaction->description) ?></span>
                        </a>
                        <form method="POST" action="/transactions/<?= $transaction->id ?>/delete" class="d-inline"
                              data-id="<?= $transaction->id ?>">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                Delete<span class="visually-hidden"> <?= View::e($transaction->description) ?></span>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php // transactions.js copies this row for every search result ?>
<template id="transaction-row">
    <tr>
        <td class="text-nowrap" data-field="date"></td>
        <td data-field="description"></td>
        <td data-field="category"></td>
        <td class="text-end text-nowrap fw-semibold" data-field="amount"></td>
        <td class="text-end text-nowrap">
            <a href="#" class="btn btn-sm btn-outline-secondary">Edit<span class="visually-hidden" data-field="name"></span></a>
            <form method="POST" class="d-inline">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-sm btn-outline-danger">Delete<span class="visually-hidden" data-field="name"></span></button>
            </form>
        </td>
    </tr>
</template>
