<?php

namespace App\Services;

use App\Models\Category;
use App\Repositories\CategoryRepository;

class CategoryService
{
    private CategoryRepository $categories;

    public function __construct()
    {
        $this->categories = new CategoryRepository();
    }

    public function allForUser(int $userId): array
    {
        return $this->categories->allForUser($userId);
    }

    /**
     * Categories split by type, used for the select in the transaction form.
     */
    public function groupedForUser(int $userId): array
    {
        $grouped = ['expense' => [], 'income' => []];
        foreach ($this->categories->allForUser($userId) as $category) {
            $grouped[$category->type][] = $category;
        }
        return $grouped;
    }

    public function find(int $id, int $userId): ?Category
    {
        return $this->categories->findForUser($id, $userId);
    }

    /**
     * Checks the category form. On edit the type can't change, so pass the existing category.
     */
    public function validate(array $input, int $userId, ?Category $existing = null): array
    {
        $errors = [];
        $name = trim($input['name'] ?? '');
        $type = $existing ? $existing->type : ($input['type'] ?? '');
        $color = $input['color'] ?? '';

        if ($name === '' || strlen($name) > 50) {
            $errors['name'] = 'Enter a name (max 50 characters).';
        } elseif (in_array($type, ['income', 'expense'], true)
            && $this->categories->nameExists($userId, $name, $type, $existing ? $existing->id : null)) {
            $errors['name'] = 'You already have a category with this name.';
        }

        if (!in_array($type, ['income', 'expense'], true)) {
            $errors['type'] = 'Choose income or expense.';
        }

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $errors['color'] = 'Choose a valid colour.';
        }

        return $errors;
    }

    public function create(int $userId, array $input): void
    {
        $this->categories->create($userId, trim($input['name']), $input['type'], strtolower($input['color']));
    }

    public function update(Category $category, array $input): void
    {
        $this->categories->update($category->id, $category->userId, trim($input['name']), strtolower($input['color']));
    }

    public function delete(Category $category): void
    {
        $this->categories->delete($category->id, $category->userId);
    }
}
