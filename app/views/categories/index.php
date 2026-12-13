<?php

use App\Core\Csrf;
use App\Core\View;

// given by the controller
/** @var \App\Models\Category[] $categories */

$groups = ['expense' => 'Expense categories', 'income' => 'Income categories'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Categories</h1>
    <a href="/categories/create" class="btn btn-primary">+ Add category</a>
</div>

<div class="row g-4">
    <?php foreach ($groups as $type => $heading): ?>
        <div class="col-lg-6">
            <h2 class="h5"><?= $heading ?></h2>
            <ul class="list-group shadow-sm">
                <?php $count = 0; ?>
                <?php foreach ($categories as $category): ?>
                    <?php if ($category->type !== $type) continue; ?>
                    <?php $count++; ?>
                    <li class="list-group-item d-flex align-items-center gap-2">
                        <span class="rounded-circle d-inline-block flex-shrink-0" aria-hidden="true"
                              style="width: 14px; height: 14px; background-color: <?= View::e($category->color) ?>"></span>
                        <span class="me-auto">
                            <?= View::e($category->name) ?>
                            <span class="text-muted small">(<?= $category->transactionCount ?> transactions)</span>
                        </span>
                        <a href="/categories/<?= $category->id ?>/edit" class="btn btn-sm btn-outline-secondary">
                            Edit<span class="visually-hidden"> <?= View::e($category->name) ?></span>
                        </a>
                        <form method="POST" action="/categories/<?= $category->id ?>/delete" class="d-inline"
                              onsubmit="return confirm('Delete this category? Its transactions will become uncategorised.');">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                Delete<span class="visually-hidden"> <?= View::e($category->name) ?></span>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
                <?php if ($count === 0): ?>
                    <li class="list-group-item text-muted">No categories yet.</li>
                <?php endif; ?>
            </ul>
        </div>
    <?php endforeach; ?>
</div>
