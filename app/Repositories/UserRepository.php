<?php

namespace App\Repositories;

use App\Models\User;

class UserRepository
{
    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::findByEmail($email);
    }

    public function findByUsername(string $username): ?User
    {
        return User::findByUsername($username);
    }

    public function create(array $data): User
    {
        $user = new User($data);
        if (isset($data['password'])) {
            $user->setPasswordAttribute($data['password']);
        }
        $user->save();
        return $user;
    }

    public function update(int $id, array $data): bool
    {
        $user = $this->find($id);

        if (!$user) {
            return false;
        }

        foreach ($data as $key => $value) {
            if ($key === 'password') {
                $user->setPasswordAttribute($value);
            } else {
                $user->$key = $value;
            }
        }

        return $user->save();
    }

    public function delete(int $id): bool
    {
        $user = $this->find($id);

        if (!$user) {
            return false;
        }

        return $user->delete();
    }

    public function all(int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;

        return User::limit($perPage)
            ->offset($offset)
            ->orderBy('created_at', 'DESC')
            ->get();
    }
}
