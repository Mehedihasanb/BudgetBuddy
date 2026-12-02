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

    /**
     * Formats an amount as euros, for example: € 1.234,56
     */
    public static function money(float $amount): string
    {
        return '€ ' . number_format($amount, 2, ',', '.');
    }

    /**
     * Black or white text, depending on what is readable on the given background colour.
     */
    public static function textColorFor(string $hex): string
    {
        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));
        $brightness = ($r * 299 + $g * 587 + $b * 114) / 1000;

        return $brightness > 140 ? '#000000' : '#ffffff';
    }

    /**
     * Formats a Y-m-d date as for example: 05 Nov 2026
     */
    public static function date(string $date): string
    {
        return date('d M Y', strtotime($date));
    }
}
