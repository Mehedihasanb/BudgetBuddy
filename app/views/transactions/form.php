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
                    <div class="alert alert-danger" role="alert">Please fix the errors below.</div>
                <?php endif; ?>

                <form method="POST" action="<?= $action ?>" novalidate>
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

                    <div class="mb-4">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control<?= Form::invalid($errors, 'description') ?>"
                               id="description" name="description" required maxlength="255"
                               value="<?= View::e($value('description', $transaction ? $transaction->description : '')) ?>"
                               <?= Form::describedBy($errors, 'description') ?>>
                        <?= Form::error($errors, 'description') ?>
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
