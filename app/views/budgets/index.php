<?php

use App\Core\Csrf;
use App\Core\Form;
use App\Core\Session;
use App\Core\View;

// given by the controller
/** @var \App\Models\Budget[] $budgets */
/** @var \App\Models\Budget|null $editing */
/** @var \App\Models\Category[] $expenseCategories */
/** @var array $errors */

$statusStyles = [
    'ok' => ['bar' => 'bg-success', 'label' => 'On track', 'badge' => 'text-bg-success'],
    'warning' => ['bar' => 'bg-warning', 'label' => 'Almost reached', 'badge' => 'text-bg-warning'],
    'over' => ['bar' => 'bg-danger', 'label' => 'Over budget', 'badge' => 'text-bg-danger'],
];

$selectedCategory = Session::old('category_id', $editing ? (string) $editing->categoryId : '');
$amount = Session::old('amount', $editing ? number_format($editing->amount, 2, '.', '') : '');
?>
<h1 class="h3 mb-1">Budgets</h1>
<p class="text-muted mb-4">
    Your monthly limit per category. Spending in <?= date('F Y') ?> is shown below.
    You get a warning at <?= \App\Models\Budget::WARNING_PERCENTAGE ?>%.
</p>

<div class="row g-4">
    <div class="col-lg-8">
        <?php if (empty($budgets)): ?>
            <div class="alert alert-info">You don't have any budgets yet. Add one with the form.</div>
        <?php endif; ?>

        <?php foreach ($budgets as $budget): ?>
            <?php $style = $statusStyles[$budget->status()]; ?>
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h2 class="h6 mb-0">
                            <span class="rounded-circle d-inline-block me-1" aria-hidden="true"
                                  style="width: 12px; height: 12px; background-color: <?= View::e($budget->categoryColor) ?>"></span>
                            <?= View::e($budget->categoryName) ?>
                            <span class="badge <?= $style['badge'] ?> ms-1"><?= $style['label'] ?></span>
                        </h2>
                        <div class="d-flex gap-2">
                            <a href="/budgets?edit=<?= $budget->id ?>" class="btn btn-sm btn-outline-secondary">
                                Change<span class="visually-hidden"> <?= View::e($budget->categoryName) ?> budget</span>
                            </a>
                            <form method="POST" action="/budgets/<?= $budget->id ?>/delete"
                                  onsubmit="return confirm('Remove this budget?');">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Remove<span class="visually-hidden"> <?= View::e($budget->categoryName) ?> budget</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="progress mb-2" role="progressbar"
                         aria-label="<?= View::e($budget->categoryName) ?> budget used"
                         aria-valuenow="<?= min($budget->percentage(), 100) ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar <?= $style['bar'] ?>" style="width: <?= min($budget->percentage(), 100) ?>%"></div>
                    </div>

                    <p class="small mb-0">
                        <?= View::money($budget->spent) ?> of <?= View::money($budget->amount) ?> spent
                        (<?= $budget->percentage() ?>%) &middot;
                        <?php if ($budget->remaining() >= 0): ?>
                            <?= View::money($budget->remaining()) ?> left
                        <?php else: ?>
                            <span class="text-danger fw-semibold"><?= View::money(abs($budget->remaining())) ?> over</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5"><?= $editing ? 'Change budget' : 'Set a budget' ?></h2>
                <form method="POST" action="/budgets" novalidate>
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-select<?= Form::invalid($errors, 'category_id') ?>" id="category_id"
                                name="category_id" required<?= Form::describedBy($errors, 'category_id') ?>>
                            <option value="">Choose a category...</option>
                            <?php foreach ($expenseCategories as $category): ?>
                                <option value="<?= $category->id ?>"<?= $selectedCategory === (string) $category->id ? ' selected' : '' ?>>
                                    <?= View::e($category->name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= Form::error($errors, 'category_id') ?>
                    </div>
                    <div class="mb-3">
                        <label for="amount" class="form-label">Monthly limit (€)</label>
                        <input type="text" inputmode="decimal" class="form-control<?= Form::invalid($errors, 'amount') ?>"
                               id="amount" name="amount" required placeholder="0.00"
                               value="<?= View::e($amount) ?>"<?= Form::describedBy($errors, 'amount') ?>>
                        <?= Form::error($errors, 'amount') ?>
                        <div class="form-text">If the category already has a budget, it is replaced.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save budget</button>
                    <?php if ($editing): ?>
                        <a href="/budgets" class="btn btn-link w-100">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
