<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Services\CategoryService;

class CategoryController extends Controller
{
    private CategoryService $categoryService;

    public function __construct()
    {
        Auth::requireLogin();
        $this->categoryService = new CategoryService();
    }

    public function index(): void
    {
        View::render('categories/index', [
            'title' => 'Categories',
            'categories' => $this->categoryService->allForUser(Auth::user()->id),
        ]);
    }

    public function create(): void
    {
        $this->showForm(null);
    }

    public function store(): void
    {
        $this->checkCsrf();

        $errors = $this->categoryService->validate($_POST, Auth::user()->id);
        if (!empty($errors)) {
            $this->backWithErrors('/categories/create', $errors, $_POST);
        }

        $this->categoryService->create(Auth::user()->id, $_POST);
        Session::flash('success', 'Category added.');
        $this->redirect('/categories');
    }

    public function edit(array $vars): void
    {
        $this->showForm($this->findOrFail($vars));
    }

    public function update(array $vars): void
    {
        $this->checkCsrf();
        $category = $this->findOrFail($vars);

        $errors = $this->categoryService->validate($_POST, Auth::user()->id, $category);
        if (!empty($errors)) {
            $this->backWithErrors("/categories/{$category->id}/edit", $errors, $_POST);
        }

        $this->categoryService->update($category, $_POST);
        Session::flash('success', 'Category updated.');
        $this->redirect('/categories');
    }

    public function delete(array $vars): void
    {
        $this->checkCsrf();
        $category = $this->findOrFail($vars);

        $this->categoryService->delete($category);
        Session::flash('success', "Category \"{$category->name}\" deleted.");
        $this->redirect('/categories');
    }

    private function showForm($category): void
    {
        View::render('categories/form', [
            'title' => $category ? 'Edit category' : 'Add category',
            'category' => $category,
            'errors' => $this->takeErrors(),
        ]);
        Session::clearOld();
    }

    private function findOrFail(array $vars)
    {
        $category = $this->categoryService->find((int) $vars['id'], Auth::user()->id);
        if ($category === null) {
            $this->notFound();
        }
        return $category;
    }
}
