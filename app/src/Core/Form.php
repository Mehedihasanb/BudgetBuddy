<?php

namespace App\Core;

/**
 * Small helpers for showing validation errors in Bootstrap forms.
 */
class Form
{
    public static function invalid(array $errors, string $field): string
    {
        return isset($errors[$field]) ? ' is-invalid' : '';
    }

    public static function describedBy(array $errors, string $field): string
    {
        return isset($errors[$field]) ? ' aria-describedby="' . $field . '-error"' : '';
    }

    public static function error(array $errors, string $field): string
    {
        if (!isset($errors[$field])) {
            return '';
        }
        return '<div id="' . $field . '-error" class="invalid-feedback">' . View::e($errors[$field]) . '</div>';
    }
}
