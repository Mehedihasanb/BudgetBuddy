<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Services\BudgetService;
use App\Services\CategoryService;
use App\Services\CsvExportService;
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
        $errors = $this->validated($data);
        if (!empty($errors)) {
            $this->backWithErrors('/transactions/create', $errors, $_POST);
        }

        $this->transactionService->create(Auth::user()->id, $data, $_FILES['receipt'] ?? null);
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
        $errors = $this->validated($data);
        if (!empty($errors)) {
            $this->backWithErrors("/transactions/{$transaction->id}/edit", $errors, $_POST);
        }

        $this->transactionService->update($transaction, $data, $_FILES['receipt'] ?? null, !empty($_POST['remove_receipt']));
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
     * Shows the receipt of a transaction. Only the owner gets it, everyone else gets a 404.
     */
    public function receipt(array $vars): void
    {
        $transaction = $this->findOrFail($vars);
        $path = $this->transactionService->receiptPath($transaction);
        if ($path === null) {
            $this->notFound();
        }

        $type = $this->transactionService->receiptType($path);
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        header('Content-Type: ' . $type);
        header('Content-Length: ' . filesize($path));
        header("Content-Disposition: inline; filename=\"receipt-{$transaction->id}.{$extension}\"");
        // the browser must not guess another type, and a PDF can't run scripts on our site
        header('X-Content-Type-Options: nosniff');
        header('Content-Security-Policy: sandbox');
        header('Cache-Control: private, max-age=3600');
        readfile($path);
    }

    /**
     * Downloads the transactions as CSV, with the same filters as the list.
     */
    public function export(): void
    {
        $input = array_filter($_GET, 'is_string');
        $input += ['from' => date('Y-m-01'), 'to' => date('Y-m-t')];

        $filters = [];
        $errors = $this->transactionService->validateFilters($input, $filters);
        if (!empty($errors)) {
            Session::flash('danger', 'The export could not be made: ' . implode(' ', $errors));
            $this->redirect('/transactions');
        }

        $transactions = $this->transactionService->search(Auth::user()->id, $filters);
        $export = new CsvExportService();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $export->fileName($filters) . '"');
        header('Cache-Control: no-store');
        $export->write($transactions, fopen('php://output', 'w'));
    }

    /**
     * Checks the form fields and the receipt together, so all errors show at once.
     */
    private function validated(array &$data): array
    {
        $errors = $this->transactionService->validate($_POST, Auth::user()->id, $data);

        $receiptError = $this->transactionService->validateReceipt($_FILES['receipt'] ?? null);
        if ($receiptError !== null) {
            $errors['receipt'] = $receiptError;
        }
        return $errors;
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
