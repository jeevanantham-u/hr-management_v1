<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\AuthService;
use App\Services\EmployeeService;
use App\Services\AttendanceService;
use App\Services\LeaveService;
use App\Services\PayrollService;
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

class EmployeeController extends Controller
{
    private EmployeeService $employeeService;

    public function __construct()
    {
        parent::__construct();
        $this->employeeService = new EmployeeService();
    }

    public function index(Request $request)
    {
        $page = (int)$request->query('page', 1);
        $perPage = (int)$request->query('per_page', 15);

        try {
            $employees = $this->employeeService->getAllEmployees($page, $perPage);
            $total = $this->employeeService->getTotalEmployees();

            $this->respondWithPagination(
                array_map(fn($emp) => $emp->toArray(), $employees),
                $total,
                $page,
                $perPage,
                'Employees retrieved successfully'
            );
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function show(Request $request)
    {
        $id = $request->route('id');

        try {
            $employee = $this->employeeService->getEmployee($id);

            if (!$employee) {
                $this->error('Employee not found', null, 404);
            }

            $this->success($employee->toArray(), 'Employee retrieved successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function store(Request $request)
    {
        $data = [
            'first_name' => $request->body('first_name'),
            'last_name' => $request->body('last_name'),
            'email' => $request->body('email'),
            'phone' => $request->body('phone'),
            'dob' => $request->body('dob'),
            'gender' => $request->body('gender'),
            'joining_date' => $request->body('joining_date'),
            'department_id' => $request->body('department_id'),
            'designation' => $request->body('designation'),
            'manager_id' => $request->body('manager_id'),
            'salary' => $request->body('salary'),
            'address' => $request->body('address'),
            'status' => 'Active'
        ];

        try {
            $employee = $this->employeeService->createEmployee($data);
            $this->success($employee->toArray(), 'Employee created successfully', 201);
        } catch (ValidationException $e) {
            $this->error('Validation failed', $e->errors(), 422);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function update(Request $request)
    {
        $id = $request->route('id');
        $data = array_filter($request->body());

        try {
            $updated = $this->employeeService->updateEmployee($id, $data);

            if (!$updated) {
                $this->error('Employee not found', null, 404);
            }

            $employee = $this->employeeService->getEmployee($id);
            $this->success($employee->toArray(), 'Employee updated successfully');
        } catch (ValidationException $e) {
            $this->error('Validation failed', $e->errors(), 422);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function destroy(Request $request)
    {
        $id = $request->route('id');

        try {
            $deleted = $this->employeeService->deleteEmployee($id);

            if (!$deleted) {
                $this->error('Employee not found', null, 404);
            }

            $this->success(null, 'Employee deleted successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function search(Request $request)
    {
        $query = $request->query('q');

        if (!$query) {
            $this->error('Search query is required', null, 400);
        }

        try {
            $results = $this->employeeService->searchEmployees($query);
            $this->success($results, 'Search completed successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}

class AttendanceController extends Controller
{
    private AttendanceService $attendanceService;

    public function __construct()
    {
        parent::__construct();
        $this->attendanceService = new AttendanceService();
    }

    public function checkIn(Request $request)
    {
        $employeeId = $request->body('employee_id');

        try {
            $attendance = $this->attendanceService->checkIn($employeeId);
            $this->success($attendance, 'Check-in successful', 201);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 400);
        }
    }

    public function checkOut(Request $request)
    {
        $employeeId = $request->body('employee_id');

        try {
            $attendance = $this->attendanceService->checkOut($employeeId);
            $this->success($attendance, 'Check-out successful');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 400);
        }
    }

    public function getEmployeeAttendance(Request $request)
    {
        $employeeId = $request->route('employee_id');
        $month = $request->query('month');

        try {
            $attendance = $this->attendanceService->getEmployeeAttendance($employeeId, $month);
            $this->success($attendance, 'Attendance records retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}

class LeaveController extends Controller
{
    private LeaveService $leaveService;

    public function __construct()
    {
        parent::__construct();
        $this->leaveService = new LeaveService();
    }

    public function apply(Request $request)
    {
        $data = [
            'employee_id' => $request->body('employee_id'),
            'leave_type_id' => $request->body('leave_type_id'),
            'start_date' => $request->body('start_date'),
            'end_date' => $request->body('end_date'),
            'reason' => $request->body('reason'),
            'status' => 'Pending'
        ];

        try {
            $this->leaveService->applyLeave($data);
            $this->success(null, 'Leave application submitted', 201);
        } catch (ValidationException $e) {
            $this->error('Validation failed', $e->errors(), 422);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function getEmployeeLeaves(Request $request)
    {
        $employeeId = $request->route('employee_id');

        try {
            $leaves = $this->leaveService->getEmployeeLeaves($employeeId);
            $this->success($leaves, 'Employee leaves retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function getPending(Request $request)
    {
        try {
            $leaves = $this->leaveService->getPendingLeaves();
            $this->success($leaves, 'Pending leaves retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function approve(Request $request)
    {
        $leaveId = $request->route('leave_id');
        $approvedBy = $_SERVER['AUTH_USER']['id'] ?? null;

        try {
            $this->leaveService->approveLeave($leaveId, $approvedBy);
            $this->success(null, 'Leave approved successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function reject(Request $request)
    {
        $leaveId = $request->route('leave_id');

        try {
            $this->leaveService->rejectLeave($leaveId);
            $this->success(null, 'Leave rejected successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}

class PayrollController extends Controller
{
    private PayrollService $payrollService;

    public function __construct()
    {
        parent::__construct();
        $this->payrollService = new PayrollService();
    }

    public function generate(Request $request)
    {
        $employeeId = $request->body('employee_id');
        $month = $request->body('month');
        $data = [
            'basic_salary' => $request->body('basic_salary'),
            'allowances' => $request->body('allowances', 0),
            'deductions' => $request->body('deductions', 0)
        ];

        try {
            $this->payrollService->generatePayroll($employeeId, $month, $data);
            $this->success(null, 'Payroll generated successfully', 201);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function getEmployeePayroll(Request $request)
    {
        $employeeId = $request->route('employee_id');

        try {
            $payroll = $this->payrollService->getEmployeePayroll($employeeId);
            $this->success($payroll, 'Employee payroll retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function getMonthPayroll(Request $request)
    {
        $month = $request->query('month');

        try {
            $payroll = $this->payrollService->getMonthPayroll($month);
            $this->success($payroll, 'Monthly payroll retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}
