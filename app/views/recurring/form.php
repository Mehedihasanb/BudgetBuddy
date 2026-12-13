<?php

use App\Core\Csrf;
use App\Core\Form;
use App\Core\Session;
use App\Core\View;

// given by the controller
/** @var string $title */
/** @var \App\Models\RecurringTransaction|null $item */
/** @var array $categories */
/** @var array $errors */

$action = $item ? "/recurring/{$item->id}/update" : '/recurring';
$hasOld = Session::old('description', "\0") !== "\0";

$selectedCategory = Session::old('category_id', $item ? (string) $item->categoryId : '');
$amount = Session::old('amount', $item ? number_format($item->amount, 2, '.', '') : '');
$description = Session::old('description', $item ? $item->description : '');
$day = Session::old('day_of_month', $item ? (string) $item->dayOfMonth : '1');
$startDate = Session::old('start_date', $item ? $item->startDate : date('Y-m-d'));
// after a validation error the checkbox shows what was sent, otherwise the saved value
$isActive = $hasOld ? Session::old('is_active') !== '' : ($item ? $item->isActive : true);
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
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control<?= Form::invalid($errors, 'description') ?>"
                               id="description" name="description" required maxlength="255" placeholder="For example: Rent"
                               value="<?= View::e($description) ?>"<?= Form::describedBy($errors, 'description') ?>>
                        <?= Form::error($errors, 'description') ?>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-select<?= Form::invalid($errors, 'category_id') ?>" id="category_id"
                                name="category_id" required<?= Form::describedBy($errors, 'category_id') ?>>
                            <option value="">Choose a category...</option>
                            <?php foreach (['expense' => 'Expenses', 'income' => 'Income'] as $type => $label): ?>
                                <optgroup label="<?= $label ?>">
                                    <?php foreach ($categories[$type] as $category): ?>
                                        <option value="<?= $category->id ?>"<?= $selectedCategory === (string) $category->id ? ' selected' : '' ?>>
                                            <?= View::e($category->name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <?= Form::error($errors, 'category_id') ?>
                    </div>

                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <label for="amount" class="form-label">Amount (€)</label>
                            <input type="text" inputmode="decimal" class="form-control<?= Form::invalid($errors, 'amount') ?>"
                                   id="amount" name="amount" required placeholder="0.00"
                                   value="<?= View::e($amount) ?>"<?= Form::describedBy($errors, 'amount') ?>>
                            <?= Form::error($errors, 'amount') ?>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label for="day_of_month" class="form-label">Day of the month</label>
                            <input type="number" min="1" max="31" class="form-control<?= Form::invalid($errors, 'day_of_month') ?>"
                                   id="day_of_month" name="day_of_month" required
                                   aria-describedby="day-help<?= isset($errors['day_of_month']) ? ' day_of_month-error' : '' ?>"
                                   value="<?= View::e($day) ?>">
                            <div id="day-help" class="form-text">In shorter months, 31 becomes the last day.</div>
                            <?= Form::error($errors, 'day_of_month') ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="start_date" class="form-label">Start date</label>
                        <input type="date" class="form-control<?= Form::invalid($errors, 'start_date') ?>" id="start_date"
                               name="start_date" required
                               value="<?= View::e($startDate) ?>"<?= Form::describedBy($errors, 'start_date') ?>>
                        <?= Form::error($errors, 'start_date') ?>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                               value="1"<?= $isActive ? ' checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active (pause it by turning this off)</label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?= $item ? 'Save changes' : 'Add recurring transaction' ?></button>
                        <a href="/recurring" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
