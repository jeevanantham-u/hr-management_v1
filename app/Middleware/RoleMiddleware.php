<?php

namespace App\Middleware;

use App\Core\Request;

class RoleMiddleware
{
    public function __construct(private array $roles = ['admin'])
    {
    }

    public function handle(Request $request)
    {
        $user = $_SERVER['AUTH_USER'] ?? null;

        if (!$user || !in_array($user['role'] ?? null, $this->roles)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Insufficient permissions'
            ]);
            exit;
        }

        return null;
    }
}
