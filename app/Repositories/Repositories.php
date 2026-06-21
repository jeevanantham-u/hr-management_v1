<?php

namespace App\Repositories;

use App\Models\Employee;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Payroll;
use App\Core\Database;

class EmployeeRepository
{
    public function all(int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;

        $employees = Employee::limit($perPage)
            ->offset($offset)
            ->orderBy('created_at', 'DESC')
            ->get();

        return $employees;
    }

    public function find(int $id): ?Employee
    {
        return Employee::find($id);
    }

    public function findByCode(string $code): ?Employee
    {
        return Employee::findByCode($code);
    }

    public function create(array $data): Employee
    {
        $employee = new Employee($data);
        $employee->save();
        return $employee;
    }

    public function update(int $id, array $data): bool
    {
        $employee = $this->find($id);

        if (!$employee) {
            return false;
        }

        foreach ($data as $key => $value) {
            $employee->$key = $value;
        }

        return $employee->save();
    }

    public function delete(int $id): bool
    {
        $employee = $this->find($id);

        if (!$employee) {
            return false;
        }

        return $employee->delete();
    }

    public function search(string $query): array
    {
        return Database::select(
            "SELECT * FROM employees WHERE 
            first_name LIKE ? OR 
            last_name LIKE ? OR 
            email LIKE ? OR 
            employee_code LIKE ?",
            ["%$query%", "%$query%", "%$query%", "%$query%"]
        );
    }

    public function getByDepartment(int $departmentId): array
    {
        return Employee::where('department_id', $departmentId)->get();
    }

    public function getTotalCount(): int
    {
        return Employee::where('status', 'Active')->count();
    }
}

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

class AttendanceRepository
{
    public function find(int $id): ?Attendance
    {
        return Attendance::find($id);
    }

    public function getByEmployee(int $employeeId, string $date = null): array
    {
        if ($date) {
            return Attendance::where('employee_id', $employeeId)
                ->where('attendance_date', $date)
                ->get();
        }

        return Attendance::where('employee_id', $employeeId)
            ->orderBy('attendance_date', 'DESC')
            ->get();
    }

    public function create(array $data): Attendance
    {
        $attendance = new Attendance($data);
        $attendance->save();
        return $attendance;
    }

    public function update(int $id, array $data): bool
    {
        $attendance = $this->find($id);

        if (!$attendance) {
            return false;
        }

        foreach ($data as $key => $value) {
            $attendance->$key = $value;
        }

        return $attendance->save();
    }

    public function getTodayAttendance(int $employeeId): ?Attendance
    {
        $today = date('Y-m-d');

        return Attendance::where('employee_id', $employeeId)
            ->where('attendance_date', $today)
            ->first();
    }
}

class LeaveRepository
{
    public function find(int $id): ?Leave
    {
        return Leave::find($id);
    }

    public function getByEmployee(int $employeeId): array
    {
        return Leave::where('employee_id', $employeeId)
            ->orderBy('start_date', 'DESC')
            ->get();
    }

    public function getPending(): array
    {
        return Leave::where('status', 'Pending')
            ->orderBy('created_at', 'ASC')
            ->get();
    }

    public function create(array $data): Leave
    {
        $leave = new Leave($data);
        $leave->save();
        return $leave;
    }

    public function update(int $id, array $data): bool
    {
        $leave = $this->find($id);

        if (!$leave) {
            return false;
        }

        foreach ($data as $key => $value) {
            $leave->$key = $value;
        }

        return $leave->save();
    }

    public function approve(int $id, int $approvedBy): bool
    {
        return $this->update($id, [
            'status' => 'Approved',
            'approved_by' => $approvedBy
        ]);
    }

    public function reject(int $id): bool
    {
        return $this->update($id, ['status' => 'Rejected']);
    }
}

class PayrollRepository
{
    public function find(int $id): ?Payroll
    {
        return Payroll::find($id);
    }

    public function getByEmployee(int $employeeId): array
    {
        return Payroll::where('employee_id', $employeeId)
            ->orderBy('month', 'DESC')
            ->get();
    }

    public function getByMonth(string $month): array
    {
        return Payroll::where('month', $month)->get();
    }

    public function create(array $data): Payroll
    {
        $payroll = new Payroll($data);
        $payroll->save();
        return $payroll;
    }

    public function update(int $id, array $data): bool
    {
        $payroll = $this->find($id);

        if (!$payroll) {
            return false;
        }

        foreach ($data as $key => $value) {
            $payroll->$key = $value;
        }

        return $payroll->save();
    }
}
