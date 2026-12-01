<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\CategoryRepository;
use App\Repositories\UserRepository;

class AuthService
{
    private UserRepository $users;
    private CategoryRepository $categories;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->categories = new CategoryRepository();
    }

    /**
     * Checks the register form. Returns a list of errors per field (empty when valid).
     */
    public function validateRegistration(array $input): array
    {
        $errors = [];
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $confirm = $input['password_confirm'] ?? '';

        if ($name === '' || strlen($name) > 100) {
            $errors['name'] = 'Enter your name (max 100 characters).';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = 'There is already an account with this email address.';
        }

        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Use at least 8 characters with at least one letter and one number.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'The passwords do not match.';
        }

        if (empty($input['privacy'])) {
            $errors['privacy'] = 'You have to accept the privacy statement to make an account.';
        }

        return $errors;
    }

    public function register(string $name, string $email, string $password): User
    {
        $this->users->beginTransaction();
        try {
            $userId = $this->users->create(trim($name), trim($email), password_hash($password, PASSWORD_DEFAULT));
            $this->categories->copyDefaultsToUser($userId);
            $this->users->commit();
        } catch (\Throwable $e) {
            $this->users->rollBack();
            throw $e;
        }

        return $this->users->findById($userId);
    }

    /**
     * Returns the user when the email and password are correct, otherwise null.
     */
    public function attempt(string $email, string $password): ?User
    {
        $user = $this->users->findByEmail(trim($email));

        if ($user === null || !password_verify($password, $user->passwordHash)) {
            return null;
        }

        return $user;
    }
}
