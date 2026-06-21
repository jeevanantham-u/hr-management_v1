<?php

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    protected string $table = 'users';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'username',
        'email',
        'password',
        'role_id',
        'is_active'
    ];
    protected array $hidden = ['password'];

    public static function findByEmail(string $email): ?self
    {
        return self::where('email', $email)->first();
    }

    public static function findByUsername(string $username): ?self
    {
        return self::where('username', $username)->first();
    }

    public function setPasswordAttribute(string $password): void
    {
        $this->attributes['password'] = password_hash($password, PASSWORD_BCRYPT);
    }

    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->attributes['password']);
    }

    public function role(): ?Role
    {
        return Role::find($this->attributes['role_id'] ?? null);
    }
}
