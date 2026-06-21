<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\AuthService;
use App\Exceptions\ValidationException;

class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct()
    {
        parent::__construct();
        $this->authService = new AuthService();
    }

    public function login(Request $request)
    {
        $email = $request->body('email');
        $password = $request->body('password');

        if (!$email || !$password) {
            $this->error('Email and password are required', null, 400);
        }

        try {
            $result = $this->authService->login($email, $password);
            $this->success($result, 'Login successful', 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 401);
        }
    }

    public function register(Request $request)
    {
        $data = [
            'username' => $request->body('username'),
            'email' => $request->body('email'),
            'password' => $request->body('password'),
            'role_id' => 4 // Default to Employee role
        ];

        try {
            $user = $this->authService->register($data);
            $this->success($user->toArray(), 'Registration successful', 201);
        } catch (ValidationException $e) {
            $this->error('Validation failed', $e->errors(), 422);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}
