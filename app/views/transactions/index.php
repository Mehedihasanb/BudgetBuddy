<?php

use App\Core\Csrf;
use App\Core\View;

$current = new DateTime($month . '-01');
$previous = (clone $current)->modify('-1 month')->format('Y-m');
$next = (clone $current)->modify('+1 month')->format('Y-m');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Transactions</h1>
    <a href="/transactions/create" class="btn btn-primary">+ Add transaction</a>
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

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-success h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Income</p>
                <p class="h4 text-success mb-0"><?= View::money($totals['income']) ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-danger h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Expenses</p>
                <p class="h4 text-danger mb-0"><?= View::money($totals['expense']) ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Balance</p>
                <p class="h4 mb-0"><?= View::money($totals['balance']) ?></p>
            </div>
        </div>
    </div>
</div>

<?php if (empty($transactions)): ?>
    <div class="alert alert-info">No transactions in this month yet.</div>
<?php else: ?>
    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Transactions in <?= $current->format('F Y') ?></caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Description</th>
                    <th scope="col">Category</th>
                    <th scope="col" class="text-end">Amount</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td class="text-nowrap"><?= View::date($transaction->date) ?></td>
                        <td>
                            <?= View::e($transaction->description) ?>
                            <?php if ($transaction->recurringId): ?>
                                <span class="badge text-bg-light border">Recurring</span>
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
                                  onsubmit="return confirm('Delete this transaction?');">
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
<?php endif; ?>
