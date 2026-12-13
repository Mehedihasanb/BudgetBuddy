<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Services\BudgetService;
use App\Services\CategoryService;
use App\Services\RecurringService;
use App\Services\TransactionService;

class TransactionController extends Controller
{
    private TransactionService $transactionService;
    private CategoryService $categoryService;

    public function __construct()
    {
        Auth::requireLogin();
        $this->transactionService = new TransactionService();
        $this->categoryService = new CategoryService();
    }

    public function index(): void
    {
        $month = $_GET['month'] ?? date('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }

        (new RecurringService())->generateForUser(Auth::user()->id);
        $transactions = $this->transactionService->allForMonth(Auth::user()->id, $month);

        View::render('transactions/index', [
            'title' => 'Transactions',
            'month' => $month,
            'transactions' => $transactions,
            'totals' => $this->transactionService->totals($transactions),
            'categories' => $this->categoryService->groupedForUser(Auth::user()->id),
            'modules' => ['/js/transactions.js'],
        ]);
    }

    public function create(): void
    {
        $this->showForm(null);
    }

    public function store(): void
    {
        $this->checkCsrf();

        $data = [];
        $errors = $this->transactionService->validate($_POST, Auth::user()->id, $data);
        if (!empty($errors)) {
            $this->backWithErrors('/transactions/create', $errors, $_POST);
        }

        $this->transactionService->create(Auth::user()->id, $data);
        Session::flash('success', 'Transaction added.');
        $this->flashBudgetWarning($data);
        $this->redirect('/transactions?month=' . substr($data['date'], 0, 7));
    }

    public function edit(array $vars): void
    {
        $this->showForm($this->findOrFail($vars));
    }

    public function update(array $vars): void
    {
        $this->checkCsrf();
        $transaction = $this->findOrFail($vars);

        $data = [];
        $errors = $this->transactionService->validate($_POST, Auth::user()->id, $data);
        if (!empty($errors)) {
            $this->backWithErrors("/transactions/{$transaction->id}/edit", $errors, $_POST);
        }

        $this->transactionService->update($transaction, $data);
        Session::flash('success', 'Transaction updated.');
        $this->flashBudgetWarning($data);
        $this->redirect('/transactions?month=' . substr($data['date'], 0, 7));
    }

    public function delete(array $vars): void
    {
        $this->checkCsrf();
        $transaction = $this->findOrFail($vars);

        $this->transactionService->delete($transaction);
        Session::flash('success', 'Transaction deleted.');
        $this->redirect('/transactions?month=' . substr($transaction->date, 0, 7));
    }

    /**
     * Shows a warning when this expense brings its category to 80% or more of the budget.
     */
    private function flashBudgetWarning(array $data): void
    {
        if ($data['type'] !== 'expense') {
            return;
        }

        $warning = (new BudgetService())->warningFor(Auth::user()->id, $data['category_id'], $data['date']);
        if ($warning !== null) {
            Session::flash('warning', $warning);
        }
    }

    private function showForm($transaction): void
    {
        View::render('transactions/form', [
            'title' => $transaction ? 'Edit transaction' : 'Add transaction',
            'transaction' => $transaction,
            'categories' => $this->categoryService->groupedForUser(Auth::user()->id),
            'errors' => $this->takeErrors(),
        ]);
        Session::clearOld();
    }

    private function findOrFail(array $vars)
    {
        $transaction = $this->transactionService->find((int) $vars['id'], Auth::user()->id);
        if ($transaction === null) {
            $this->notFound();
        }
        return $transaction;
    }
}
