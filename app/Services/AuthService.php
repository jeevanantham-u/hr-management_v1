<?php

namespace App\Services;

use App\Repositories\UserRepository;
use App\Exceptions\UnauthorizedException;
use App\Models\User;

class AuthService
{
    private UserRepository $userRepository;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
    }

    public function login(string $email, string $password): array
    {
        $user = $this->userRepository->findByEmail($email);

        if (!$user || !$user->verifyPassword($password)) {
            throw new UnauthorizedException('Invalid email or password');
        }

        if (!$user->is_active) {
            throw new UnauthorizedException('User account is inactive');
        }

        $token = $this->generateToken($user);

        return [
            'user' => $user->toArray(),
            'token' => $token
        ];
    }

    public function register(array $data): User
    {
        $existing = $this->userRepository->findByEmail($data['email']);

        if ($existing) {
            throw new \Exception('Email already exists');
        }

        $user = $this->userRepository->create($data);
        return $user;
    }

    private function generateToken(User $user): string
    {
        $jwtSecret = getenv('JWT_SECRET') ?: 'your-secret-key';

        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload = json_encode([
            'id' => $user->id,
            'email' => $user->email,
            'role' => $user->role_id,
            'iat' => time(),
            'exp' => time() + (7 * 24 * 60 * 60) // 7 days
        ]);

        $headerEncoded = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
        $payloadEncoded = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');

        $signature = hash_hmac(
            'sha256',
            "$headerEncoded.$payloadEncoded",
            $jwtSecret,
            true
        );

        $signatureEncoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        return "$headerEncoded.$payloadEncoded.$signatureEncoded";
    }
}
