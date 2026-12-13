<?php

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Csrf;

/**
 * Base for all controllers that return JSON.
 */
abstract class ApiController
{
    protected int $userId;

    public function __construct()
    {
        if (!Auth::check()) {
            $this->error('You have to log in first.', 401);
        }
        $this->userId = Auth::user()->id;

        // everything that changes data needs the csrf token in a header
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' && !Csrf::isValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            $this->error('Invalid or missing CSRF token.', 403);
        }

        // the session is not changed after this, so other requests don't have to wait for it
        session_write_close();
    }

    protected function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function error(string $message, int $status, array $errors = []): void
    {
        $body = ['message' => $message];
        if (!empty($errors)) {
            $body['errors'] = $errors;
        }
        $this->json($body, $status);
    }

    protected function noContent(): void
    {
        http_response_code(204);
        exit;
    }

    /**
     * Reads the JSON body of the request.
     */
    protected function body(): array
    {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $this->error('The request body is not valid JSON.', 400);
        }
        return $this->onlyText($body);
    }

    protected function query(): array
    {
        return $this->onlyText($_GET);
    }

    /**
     * Month from the url (?month=2026-12), the current month when it is left out.
     */
    protected function month(): string
    {
        $month = $this->query()['month'] ?? date('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month)) {
            $this->error('Use the format YYYY-MM for the month.', 422, ['month' => 'Invalid month.']);
        }
        return $month;
    }

    /**
     * Input can contain nested arrays, the services only expect text and numbers.
     */
    private function onlyText(array $input): array
    {
        return array_map('strval', array_filter($input, 'is_scalar'));
    }
}
