<?php

namespace App\Core;

class View
{
    private const VIEWS_PATH = __DIR__ . '/../../views/';

    /**
     * Renders a view inside the main layout.
     * Example: View::render('auth/login', ['title' => 'Log in']);
     */
    public static function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);

        $content = self::capture($view, $data);
        echo self::capture('layout', array_merge($data, ['content' => $content]));
    }

    private static function capture(string $view, array $data): string
    {
        extract($data);

        ob_start();
        require self::VIEWS_PATH . $view . '.php';
        return ob_get_clean();
    }

    /**
     * Escapes a value for safe output in HTML.
     */
    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
