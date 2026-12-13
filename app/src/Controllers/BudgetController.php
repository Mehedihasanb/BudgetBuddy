<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Services\BudgetService;
use App\Services\CategoryService;
use App\Services\RecurringService;

class BudgetController extends Controller
{
    private BudgetService $budgetService;
    private CategoryService $categoryService;

    public function __construct()
    {
        Auth::requireLogin();
        $this->budgetService = new BudgetService();
        $this->categoryService = new CategoryService();
    }

    public function index(): void
    {
        $userId = Auth::user()->id;
        (new RecurringService())->generateForUser($userId);

        $budgets = $this->budgetService->allWithSpending($userId, date('Y-m'));

        // when "Change" is clicked, the form is filled in with that budget
        $editing = null;
        if (isset($_GET['edit'])) {
            $editing = $this->budgetService->find((int) $_GET['edit'], $userId);
        }

        View::render('budgets/index', [
            'title' => 'Budgets',
            'budgets' => $budgets,
            'editing' => $editing,
            'expenseCategories' => $this->categoryService->groupedForUser($userId)['expense'],
            'errors' => $this->takeErrors(),
        ]);
        Session::clearOld();
    }

    public function store(): void
    {
        $this->checkCsrf();

        $data = [];
        $errors = $this->budgetService->validate($_POST, Auth::user()->id, $data);
        if (!empty($errors)) {
            $this->backWithErrors('/budgets', $errors, $_POST);
        }

        $this->budgetService->save(Auth::user()->id, $data);
        Session::flash('success', 'Budget saved.');
        $this->redirect('/budgets');
    }

    public function delete(array $vars): void
    {
        $this->checkCsrf();

        $budget = $this->budgetService->find((int) $vars['id'], Auth::user()->id);
        if ($budget === null) {
            $this->notFound();
        }

        $this->budgetService->delete($budget);
        Session::flash('success', "Budget for {$budget->categoryName} removed.");
        $this->redirect('/budgets');
    }
}
