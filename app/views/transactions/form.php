<?php

use App\Core\Csrf;
use App\Core\Form;
use App\Core\Session;
use App\Core\View;

// given by the controller
/** @var string $title */
/** @var \App\Models\Transaction|null $transaction */
/** @var array $categories */
/** @var array $errors */

// values: old input after an error, otherwise the transaction being edited, otherwise empty
$value = function (string $field, string $fromTransaction = '') {
    return Session::old($field, $fromTransaction);
};

$action = $transaction ? "/transactions/{$transaction->id}/update" : '/transactions';
$selectedCategory = $value('category_id', $transaction ? (string) $transaction->categoryId : '');
$amount = $transaction ? number_format($transaction->amount, 2, '.', '') : '';
?>
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <h1 class="h3 mb-3"><?= View::e($title) ?></h1>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        Please fix the errors below. If you chose a receipt, choose it again.
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= $action ?>" enctype="multipart/form-data" novalidate>
                    <?= Csrf::field() ?>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-select<?= Form::invalid($errors, 'category_id') ?>" id="category_id"
                                name="category_id" required<?= Form::describedBy($errors, 'category_id') ?>>
                            <option value="">Choose a category...</option>
                            <optgroup label="Expenses">
                                <?php foreach ($categories['expense'] as $category): ?>
                                    <option value="<?= $category->id ?>"<?= $selectedCategory === (string) $category->id ? ' selected' : '' ?>>
                                        <?= View::e($category->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Income">
                                <?php foreach ($categories['income'] as $category): ?>
                                    <option value="<?= $category->id ?>"<?= $selectedCategory === (string) $category->id ? ' selected' : '' ?>>
                                        <?= View::e($category->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                        <?= Form::error($errors, 'category_id') ?>
                    </div>

                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <label for="amount" class="form-label">Amount (€)</label>
                            <input type="text" inputmode="decimal" class="form-control<?= Form::invalid($errors, 'amount') ?>"
                                   id="amount" name="amount" required placeholder="0.00"
                                   value="<?= View::e($value('amount', $amount)) ?>"<?= Form::describedBy($errors, 'amount') ?>>
                            <?= Form::error($errors, 'amount') ?>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control<?= Form::invalid($errors, 'date') ?>" id="date"
                                   name="date" required
                                   value="<?= View::e($value('date', $transaction ? $transaction->date : date('Y-m-d'))) ?>"
                                   <?= Form::describedBy($errors, 'date') ?>>
                            <?= Form::error($errors, 'date') ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control<?= Form::invalid($errors, 'description') ?>"
                               id="description" name="description" required maxlength="255"
                               value="<?= View::e($value('description', $transaction ? $transaction->description : '')) ?>"
                               <?= Form::describedBy($errors, 'description') ?>>
                        <?= Form::error($errors, 'description') ?>
                    </div>

                    <div class="mb-4">
                        <label for="receipt" class="form-label">Receipt <span class="text-muted">(optional)</span></label>
                        <?php if ($transaction && $transaction->receiptPath): ?>
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                                <a href="/transactions/<?= $transaction->id ?>/receipt" target="_blank" rel="noopener">
                                    View current receipt<span class="visually-hidden"> (opens in a new tab)</span>
                                </a>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="remove_receipt" name="remove_receipt" value="1"
                                        <?= Session::old('remove_receipt') ? ' checked' : '' ?>>
                                    <label class="form-check-label" for="remove_receipt">Remove receipt</label>
                                </div>
                            </div>
                        <?php endif; ?>
                        <input type="file" class="form-control<?= Form::invalid($errors, 'receipt') ?>" id="receipt" name="receipt"
                               accept="image/jpeg,image/png,image/webp,application/pdf"
                               aria-describedby="receipt-help<?= isset($errors['receipt']) ? ' receipt-error' : '' ?>">
                        <div id="receipt-help" class="form-text">
                            JPG, PNG, WebP or PDF, max 5 MB.<?= $transaction && $transaction->receiptPath ? ' A new file replaces the current receipt.' : '' ?>
                        </div>
                        <?= Form::error($errors, 'receipt') ?>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?= $transaction ? 'Save changes' : 'Add transaction' ?></button>
                        <a href="/transactions" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
