<?php

namespace App\Models;

class User
{
    public int $id;
    public string $name;
    public string $email;
    public string $passwordHash;
    public string $role;
    public bool $isBlocked;
    public string $createdAt;

    public static function fromRow(array $row): self
    {
        $user = new self();
        $user->id = (int) $row['id'];
        $user->name = $row['name'];
        $user->email = $row['email'];
        $user->passwordHash = $row['password_hash'];
        $user->role = $row['role'];
        $user->isBlocked = (bool) $row['is_blocked'];
        $user->createdAt = $row['created_at'];
        return $user;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
