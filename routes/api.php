<?php

/**
 * API Routes
 * Define all REST API endpoints here
 */

use App\Controllers\AuthController;
use App\Controllers\EmployeeController;
use App\Controllers\AttendanceController;
use App\Controllers\LeaveController;
use App\Controllers\PayrollController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

// Authentication routes (Public)
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/register', [AuthController::class, 'register']);

// Employee routes (Protected)
$router->get('/api/employees', [EmployeeController::class, 'index'])
    ->middleware(AuthMiddleware::class);

$router->get('/api/employees/search', [EmployeeController::class, 'search'])
    ->middleware(AuthMiddleware::class);

$router->get('/api/employees/{id}', [EmployeeController::class, 'show'])
    ->middleware(AuthMiddleware::class);

$router->post('/api/employees', [EmployeeController::class, 'store'])
    ->middleware([AuthMiddleware::class, RoleMiddleware::class]);

$router->put('/api/employees/{id}', [EmployeeController::class, 'update'])
    ->middleware(AuthMiddleware::class);

$router->delete('/api/employees/{id}', [EmployeeController::class, 'destroy'])
    ->middleware(AuthMiddleware::class);

// Attendance routes (Protected)
$router->post('/api/attendance/check-in', [AttendanceController::class, 'checkIn'])
    ->middleware(AuthMiddleware::class);

$router->post('/api/attendance/check-out', [AttendanceController::class, 'checkOut'])
    ->middleware(AuthMiddleware::class);

$router->get('/api/attendance/employees/{employee_id}', [AttendanceController::class, 'getEmployeeAttendance'])
    ->middleware(AuthMiddleware::class);

// Leave routes (Protected)
$router->post('/api/leaves/apply', [LeaveController::class, 'apply'])
    ->middleware(AuthMiddleware::class);

$router->get('/api/leaves/employees/{employee_id}', [LeaveController::class, 'getEmployeeLeaves'])
    ->middleware(AuthMiddleware::class);

$router->get('/api/leaves/pending', [LeaveController::class, 'getPending'])
    ->middleware(AuthMiddleware::class);

$router->post('/api/leaves/{leave_id}/approve', [LeaveController::class, 'approve'])
    ->middleware(AuthMiddleware::class);

$router->post('/api/leaves/{leave_id}/reject', [LeaveController::class, 'reject'])
    ->middleware(AuthMiddleware::class);

// Payroll routes (Protected)
$router->post('/api/payroll/generate', [PayrollController::class, 'generate'])
    ->middleware(AuthMiddleware::class);

$router->get('/api/payroll/employees/{employee_id}', [PayrollController::class, 'getEmployeePayroll'])
    ->middleware(AuthMiddleware::class);

$router->get('/api/payroll/month', [PayrollController::class, 'getMonthPayroll'])
    ->middleware(AuthMiddleware::class);

// Health check endpoint (No auth required)
$router->get('/api/health', function (Request $request) {
    json_response(true, 'Application is running', [
        'status' => 'ok',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});
