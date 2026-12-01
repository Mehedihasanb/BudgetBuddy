<?php

namespace App\Core;

class Csrf
{
    public static function token(): string
    {
        if (!Session::get('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    public static function isValid(?string $token): bool
    {
        return is_string($token) && hash_equals(self::token(), $token);
    }
}
