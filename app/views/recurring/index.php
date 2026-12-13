<?php

use App\Core\Csrf;
use App\Core\View;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
    <h1 class="h3 mb-0">Recurring transactions</h1>
    <a href="/recurring/create" class="btn btn-primary">+ Add recurring</a>
</div>
<p class="text-muted mb-4">
    These are added to your transactions automatically every month, on the day you choose.
</p>

<?php if (empty($items)): ?>
    <div class="alert alert-info">No recurring transactions yet, for example rent or a subscription.</div>
<?php else: ?>
    <div class="table-responsive overflow-y-hidden position-relative bg-white rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <caption class="visually-hidden">Recurring transactions</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Description</th>
                    <th scope="col">Category</th>
                    <th scope="col">Every month on</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Amount</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr class="<?= $item->isActive ? '' : 'text-muted' ?>">
                        <td><?= View::e($item->description) ?></td>
                        <td>
                            <?php if ($item->categoryName): ?>
                                <span class="badge" style="background-color: <?= View::e($item->categoryColor) ?>; color: <?= View::textColorFor($item->categoryColor) ?>">
                                    <?= View::e($item->categoryName) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">Uncategorised</span>
                            <?php endif; ?>
                        </td>
                        <td>Day <?= $item->dayOfMonth ?></td>
                        <td>
                            <?php if ($item->isActive): ?>
                                <span class="badge text-bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Paused</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap fw-semibold <?= $item->isIncome() ? 'text-success' : 'text-danger' ?>">
                            <?= $item->isIncome() ? '+' : '-' ?> <?= View::money($item->amount) ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="/recurring/<?= $item->id ?>/edit" class="btn btn-sm btn-outline-secondary">
                                Edit<span class="visually-hidden"> <?= View::e($item->description) ?></span>
                            </a>
                            <form method="POST" action="/recurring/<?= $item->id ?>/delete" class="d-inline"
                                  onsubmit="return confirm('Delete this recurring transaction? Transactions it already added are kept.');">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Delete<span class="visually-hidden"> <?= View::e($item->description) ?></span>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
