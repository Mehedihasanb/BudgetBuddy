<?php

namespace App\Services;

use App\Core\View;
use App\Models\Budget;
use App\Repositories\BudgetRepository;
use App\Repositories\CategoryRepository;

class BudgetService
{
    private BudgetRepository $budgets;
    private CategoryRepository $categories;

    public function __construct()
    {
        $this->budgets = new BudgetRepository();
        $this->categories = new CategoryRepository();
    }

    public function allWithSpending(int $userId, string $month): array
    {
        return $this->budgets->allWithSpending($userId, $month);
    }

    public function find(int $id, int $userId): ?Budget
    {
        return $this->budgets->findForUser($id, $userId);
    }

    /**
     * Checks the budget form. Fills $data with clean values.
     */
    public function validate(array $input, int $userId, ?array &$data = null): array
    {
        $errors = [];
        $data = [];

        $category = $this->categories->findForUser((int) ($input['category_id'] ?? 0), $userId);
        if ($category === null || $category->type !== 'expense') {
            $errors['category_id'] = 'Choose an expense category.';
        } else {
            $data['category_id'] = $category->id;
        }

        $amount = str_replace(',', '.', trim($input['amount'] ?? ''));
        if (!is_numeric($amount) || (float) $amount < 0.01 || (float) $amount > 1000000) {
            $errors['amount'] = 'Enter an amount between 0,01 and 1.000.000.';
        } else {
            $data['amount'] = round((float) $amount, 2);
        }

        return $errors;
    }

    public function save(int $userId, array $data): void
    {
        $this->budgets->save($userId, $data['category_id'], $data['amount']);
    }

    public function delete(Budget $budget): void
    {
        $this->budgets->delete($budget->id, $budget->userId);
    }

    /**
     * Returns a warning text when the category is at 80% or more of its budget in that month.
     * Used after a transaction is added or changed.
     */
    public function warningFor(int $userId, ?int $categoryId, string $date): ?string
    {
        if ($categoryId === null) {
            return null;
        }

        $budget = $this->budgets->findForCategory($userId, $categoryId, substr($date, 0, 7));
        if ($budget === null || $budget->status() === 'ok') {
            return null;
        }

        if ($budget->status() === 'over') {
            return "You are over your {$budget->categoryName} budget: "
                . View::money($budget->spent) . ' of ' . View::money($budget->amount) . ' spent.';
        }

        return "Careful: you have used {$budget->percentage()}% of your {$budget->categoryName} budget "
            . '(' . View::money($budget->remaining()) . ' left).';
    }
}
