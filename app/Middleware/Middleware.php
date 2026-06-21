<?php

namespace App\Middleware;

use App\Core\Request;
use App\Exceptions\UnauthorizedException;

class AuthMiddleware
{
    public function handle(Request $request)
    {
        $token = $request->bearerToken();

        if (!$token) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'No token provided'
            ]);
            exit;
        }

        try {
            $user = $this->validateToken($token);
            // Store user in request for later access
            $_SERVER['AUTH_USER'] = $user;
            return null; // Middleware passes
        } catch (\Exception $e) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit;
        }
    }

    private function validateToken(string $token): array
    {
        // Basic token validation - in production, use Firebase JWT or similar
        $jwtSecret = getenv('JWT_SECRET') ?: 'your-secret-key';

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new UnauthorizedException('Invalid token format');
        }

        // Verify signature (simplified)
        $header = json_decode(base64_decode($parts[0]), true);
        $payload = json_decode(base64_decode($parts[1]), true);
        $signature = $parts[2];

        // In production, verify the signature properly
        $expectedSignature = hash_hmac(
            'sha256',
            $parts[0] . '.' . $parts[1],
            $jwtSecret,
            true
        );

        $expectedSignature = rtrim(strtr(base64_encode($expectedSignature), '+/', '-_'), '=');

        if ($signature !== $expectedSignature) {
            throw new UnauthorizedException('Invalid token signature');
        }

        // Check token expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new UnauthorizedException('Token expired');
        }

        return $payload;
    }
}

class RoleMiddleware
{
    public function __construct(private array $roles)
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

class PermissionMiddleware
{
    public function __construct(private string $permission)
    {
    }

    public function handle(Request $request)
    {
        $user = $_SERVER['AUTH_USER'] ?? null;

        if (!$user) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Unauthorized'
            ]);
            exit;
        }

        // Check user permissions (implement based on your system)
        $hasPermission = $this->checkPermission($user['id'], $this->permission);

        if (!$hasPermission) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Permission denied'
            ]);
            exit;
        }

        return null;
    }

    private function checkPermission(int $userId, string $permission): bool
    {
        // Implement permission checking logic
        // This is a placeholder
        return true;
    }
}
