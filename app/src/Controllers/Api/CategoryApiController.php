<?php

namespace App\Controllers\Api;

use App\Services\CategoryService;

class CategoryApiController extends ApiController
{
    public function index(): void
    {
        $this->json(['categories' => (new CategoryService())->allForUser($this->userId)]);
    }
}
