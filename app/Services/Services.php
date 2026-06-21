<?php

namespace App\Services;

use App\Repositories\EmployeeRepository;
use App\Repositories\UserRepository;
use App\Repositories\AttendanceRepository;
use App\Repositories\LeaveRepository;
use App\Repositories\PayrollRepository;
use App\Exceptions\ValidationException;
use App\Exceptions\UnauthorizedException;
use App\Models\Employee;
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
            throw new ValidationException(['email' => 'Email already exists']);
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

class EmployeeService
{
    private EmployeeRepository $repository;

    public function __construct()
    {
        $this->repository = new EmployeeRepository();
    }

    public function getAllEmployees(int $page = 1, int $perPage = 15): array
    {
        return $this->repository->all($page, $perPage);
    }

    public function getEmployee(int $id): ?Employee
    {
        return $this->repository->find($id);
    }

    public function createEmployee(array $data): Employee
    {
        $this->validateEmployeeData($data);

        // Generate employee code if not provided
        if (empty($data['employee_code'])) {
            $data['employee_code'] = $this->generateEmployeeCode();
        }

        return $this->repository->create($data);
    }

    public function updateEmployee(int $id, array $data): bool
    {
        $employee = $this->repository->find($id);

        if (!$employee) {
            throw new \Exception("Employee not found");
        }

        $this->validateEmployeeData($data, false);

        return $this->repository->update($id, $data);
    }

    public function deleteEmployee(int $id): bool
    {
        $employee = $this->repository->find($id);

        if (!$employee) {
            throw new \Exception("Employee not found");
        }

        return $this->repository->delete($id);
    }

    public function searchEmployees(string $query): array
    {
        return $this->repository->search($query);
    }

    public function getEmployeesByDepartment(int $departmentId): array
    {
        return $this->repository->getByDepartment($departmentId);
    }

    public function getTotalEmployees(): int
    {
        return $this->repository->getTotalCount();
    }

    private function validateEmployeeData(array $data, bool $isCreate = true): void
    {
        $errors = [];

        if ($isCreate && empty($data['first_name'])) {
            $errors['first_name'] = 'First name is required';
        }

        if ($isCreate && empty($data['last_name'])) {
            $errors['last_name'] = 'Last name is required';
        }

        if ($isCreate && empty($data['email'])) {
            $errors['email'] = 'Email is required';
        } elseif (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email must be valid';
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }
    }

    private function generateEmployeeCode(): string
    {
        $year = date('Y');
        $randomNumber = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        return "EMP-$year-$randomNumber";
    }
}

class AttendanceService
{
    private AttendanceRepository $repository;

    public function __construct()
    {
        $this->repository = new AttendanceRepository();
    }

    public function checkIn(int $employeeId): array
    {
        $today = date('Y-m-d');
        $existingAttendance = $this->repository->getTodayAttendance($employeeId);

        if ($existingAttendance) {
            throw new \Exception("Employee already checked in today");
        }

        $data = [
            'employee_id' => $employeeId,
            'check_in' => date('Y-m-d H:i:s'),
            'attendance_date' => $today
        ];

        $attendance = $this->repository->create($data);

        return $attendance->toArray();
    }

    public function checkOut(int $employeeId): array
    {
        $attendance = $this->repository->getTodayAttendance($employeeId);

        if (!$attendance) {
            throw new \Exception("No check-in found for today");
        }

        $checkInTime = strtotime($attendance->check_in);
        $checkOutTime = time();
        $totalSeconds = $checkOutTime - $checkInTime;
        $totalHours = round($totalSeconds / 3600, 2);

        $data = [
            'check_out' => date('Y-m-d H:i:s'),
            'total_hours' => $totalHours
        ];

        $this->repository->update($attendance->id, $data);

        return $this->repository->find($attendance->id)->toArray();
    }

    public function getEmployeeAttendance(int $employeeId, ?string $month = null): array
    {
        return $this->repository->getByEmployee($employeeId, $month);
    }
}

class LeaveService
{
    private LeaveRepository $repository;

    public function __construct()
    {
        $this->repository = new LeaveRepository();
    }

    public function applyLeave(array $data): void
    {
        $this->validateLeaveData($data);

        $this->repository->create($data);
    }

    public function getEmployeeLeaves(int $employeeId): array
    {
        return $this->repository->getByEmployee($employeeId);
    }

    public function getPendingLeaves(): array
    {
        return $this->repository->getPending();
    }

    public function approveLeave(int $leaveId, int $approvedBy): bool
    {
        return $this->repository->approve($leaveId, $approvedBy);
    }

    public function rejectLeave(int $leaveId): bool
    {
        return $this->repository->reject($leaveId);
    }

    private function validateLeaveData(array $data): void
    {
        $errors = [];

        if (empty($data['start_date'])) {
            $errors['start_date'] = 'Start date is required';
        }

        if (empty($data['end_date'])) {
            $errors['end_date'] = 'End date is required';
        }

        if (!empty($data['start_date']) && !empty($data['end_date'])) {
            $startDate = strtotime($data['start_date']);
            $endDate = strtotime($data['end_date']);

            if ($endDate < $startDate) {
                $errors['end_date'] = 'End date must be after start date';
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }
    }
}

class PayrollService
{
    private PayrollRepository $repository;

    public function __construct()
    {
        $this->repository = new PayrollRepository();
    }

    public function generatePayroll(int $employeeId, string $month, array $data): void
    {
        $payrollData = array_merge($data, [
            'employee_id' => $employeeId,
            'month' => $month,
            'generated_at' => date('Y-m-d H:i:s')
        ]);

        // Calculate net salary
        $basicSalary = (float)($payrollData['basic_salary'] ?? 0);
        $allowances = (float)($payrollData['allowances'] ?? 0);
        $deductions = (float)($payrollData['deductions'] ?? 0);

        $payrollData['net_salary'] = $basicSalary + $allowances - $deductions;

        $this->repository->create($payrollData);
    }

    public function getEmployeePayroll(int $employeeId): array
    {
        return $this->repository->getByEmployee($employeeId);
    }

    public function getMonthPayroll(string $month): array
    {
        return $this->repository->getByMonth($month);
    }
}
