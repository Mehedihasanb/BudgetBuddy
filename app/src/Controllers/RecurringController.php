<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Services\CategoryService;
use App\Services\RecurringService;

class RecurringController extends Controller
{
    private RecurringService $recurringService;
    private CategoryService $categoryService;

    public function __construct()
    {
        Auth::requireLogin();
        $this->recurringService = new RecurringService();
        $this->categoryService = new CategoryService();
    }

    public function index(): void
    {
        View::render('recurring/index', [
            'title' => 'Recurring transactions',
            'items' => $this->recurringService->allForUser(Auth::user()->id),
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
        $errors = $this->recurringService->validate($_POST, Auth::user()->id, $data);
        if (!empty($errors)) {
            $this->backWithErrors('/recurring/create', $errors, $_POST);
        }

        $this->recurringService->create(Auth::user()->id, $data);
        Session::flash('success', 'Recurring transaction added.');
        $this->redirect('/recurring');
    }

    public function edit(array $vars): void
    {
        $this->showForm($this->findOrFail($vars));
    }

    public function update(array $vars): void
    {
        $this->checkCsrf();
        $item = $this->findOrFail($vars);

        $data = [];
        $errors = $this->recurringService->validate($_POST, Auth::user()->id, $data);
        if (!empty($errors)) {
            $this->backWithErrors("/recurring/{$item->id}/edit", $errors, $_POST);
        }

        $this->recurringService->update($item, $data);
        Session::flash('success', 'Recurring transaction updated.');
        $this->redirect('/recurring');
    }

    public function delete(array $vars): void
    {
        $this->checkCsrf();
        $item = $this->findOrFail($vars);

        $this->recurringService->delete($item);
        Session::flash('success', 'Recurring transaction deleted. Transactions it already added are kept.');
        $this->redirect('/recurring');
    }

    private function showForm($item): void
    {
        View::render('recurring/form', [
            'title' => $item ? 'Edit recurring transaction' : 'Add recurring transaction',
            'item' => $item,
            'categories' => $this->categoryService->groupedForUser(Auth::user()->id),
            'errors' => $this->takeErrors(),
        ]);
        Session::clearOld();
    }

    private function findOrFail(array $vars)
    {
        $item = $this->recurringService->find((int) $vars['id'], Auth::user()->id);
        if ($item === null) {
            $this->notFound();
        }
        return $item;
    }
}
