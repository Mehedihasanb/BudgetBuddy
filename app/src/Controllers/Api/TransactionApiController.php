<?php

namespace App\Controllers\Api;

use App\Models\Transaction;
use App\Services\BudgetService;
use App\Services\TransactionService;

class TransactionApiController extends ApiController
{
    private TransactionService $transactionService;

    public function __construct()
    {
        parent::__construct();
        $this->transactionService = new TransactionService();
    }

    public function index(): void
    {
        $filters = [];
        $errors = $this->transactionService->validateFilters($this->query(), $filters);
        if (!empty($errors)) {
            $this->error('Some filters are not valid.', 422, $errors);
        }

        $transactions = $this->transactionService->search($this->userId, $filters);

        $this->json([
            'transactions' => $transactions,
            'totals' => $this->transactionService->totals($transactions),
        ]);
    }

    public function show(array $vars): void
    {
        $this->json($this->findOrFail($vars));
    }

    public function store(): void
    {
        $data = $this->validated();
        $id = $this->transactionService->create($this->userId, $data);

        header("Location: /api/transactions/{$id}");
        $this->json($this->withWarning($id, $data), 201);
    }

    public function update(array $vars): void
    {
        $transaction = $this->findOrFail($vars);
        $data = $this->validated();
        $this->transactionService->update($transaction, $data);

        $this->json($this->withWarning($transaction->id, $data));
    }

    public function delete(array $vars): void
    {
        $this->transactionService->delete($this->findOrFail($vars));
        $this->noContent();
    }

    private function validated(): array
    {
        $data = [];
        $errors = $this->transactionService->validate($this->body(), $this->userId, $data);
        if (!empty($errors)) {
            $this->error('The transaction is not valid.', 422, $errors);
        }
        return $data;
    }

    private function withWarning(int $id, array $data): array
    {
        $warning = null;
        if ($data['type'] === 'expense') {
            $warning = (new BudgetService())->warningFor($this->userId, $data['category_id'], $data['date']);
        }

        return [
            'transaction' => $this->transactionService->find($id, $this->userId),
            'budget_warning' => $warning,
        ];
    }

    private function findOrFail(array $vars): Transaction
    {
        $transaction = $this->transactionService->find((int) $vars['id'], $this->userId);
        if ($transaction === null) {
            $this->error('Transaction not found.', 404);
        }
        return $transaction;
    }
}
