<?php

use App\Core\Csrf;
use App\Core\Form;
use App\Core\Session;
use App\Core\View;

// given by the controller
/** @var string $title */
/** @var \App\Models\Category|null $category */
/** @var array $errors */

$action = $category ? "/categories/{$category->id}/update" : '/categories';
$type = Session::old('type', $category ? $category->type : 'expense');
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
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control<?= Form::invalid($errors, 'name') ?>" id="name"
                               name="name" required maxlength="50"
                               value="<?= View::e(Session::old('name', $category ? $category->name : '')) ?>"
                               <?= Form::describedBy($errors, 'name') ?>>
                        <?= Form::error($errors, 'name') ?>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">Type</legend>
                        <?php if ($category): ?>
                            <p class="mb-0"><?= $category->type === 'income' ? 'Income' : 'Expense' ?>
                                <span class="text-muted small">(the type can't be changed)</span></p>
                        <?php else: ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="type" id="type-expense" value="expense"
                                    <?= $type === 'expense' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="type-expense">Expense</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="type" id="type-income" value="income"
                                    <?= $type === 'income' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="type-income">Income</label>
                            </div>
                            <?php if (isset($errors['type'])): ?>
                                <div class="text-danger small"><?= View::e($errors['type']) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </fieldset>

                    <div class="mb-4">
                        <label for="color" class="form-label">Colour</label>
                        <input type="color" class="form-control form-control-color<?= Form::invalid($errors, 'color') ?>"
                               id="color" name="color"
                               value="<?= View::e(Session::old('color', $category ? $category->color : '#0d6efd')) ?>"
                               <?= Form::describedBy($errors, 'color') ?>>
                        <?= Form::error($errors, 'color') ?>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?= $category ? 'Save changes' : 'Add category' ?></button>
                        <a href="/categories" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
