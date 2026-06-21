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

class Employee extends Model
{
    protected string $table = 'employees';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'employee_code',
        'first_name',
        'last_name',
        'email',
        'phone',
        'dob',
        'gender',
        'joining_date',
        'department_id',
        'designation',
        'manager_id',
        'salary',
        'address',
        'status'
    ];

    public static function findByCode(string $code): ?self
    {
        return self::where('employee_code', $code)->first();
    }

    public function department(): ?Department
    {
        return Department::find($this->attributes['department_id'] ?? null);
    }

    public function manager(): ?self
    {
        return self::find($this->attributes['manager_id'] ?? null);
    }

    public function getFullName(): string
    {
        return $this->attributes['first_name'] . ' ' . $this->attributes['last_name'];
    }
}

class Department extends Model
{
    protected string $table = 'departments';
    protected string $primaryKey = 'id';
    protected array $fillable = ['name', 'code'];

    public static function findByCode(string $code): ?self
    {
        return self::where('code', $code)->first();
    }

    public function employees(): array
    {
        return Employee::where('department_id', $this->attributes['id'])->get();
    }
}

class Attendance extends Model
{
    protected string $table = 'attendance';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'employee_id',
        'check_in',
        'check_out',
        'total_hours',
        'attendance_date'
    ];

    public function employee(): ?Employee
    {
        return Employee::find($this->attributes['employee_id'] ?? null);
    }
}

class Leave extends Model
{
    protected string $table = 'leaves';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'reason',
        'status',
        'approved_by'
    ];

    public function employee(): ?Employee
    {
        return Employee::find($this->attributes['employee_id'] ?? null);
    }

    public function leaveType(): ?LeaveType
    {
        return LeaveType::find($this->attributes['leave_type_id'] ?? null);
    }

    public function approver(): ?User
    {
        return User::find($this->attributes['approved_by'] ?? null);
    }
}

class LeaveType extends Model
{
    protected string $table = 'leave_types';
    protected string $primaryKey = 'id';
    protected array $fillable = ['name'];
}

class Payroll extends Model
{
    protected string $table = 'payroll';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'employee_id',
        'month',
        'basic_salary',
        'allowances',
        'deductions',
        'net_salary'
    ];

    public function employee(): ?Employee
    {
        return Employee::find($this->attributes['employee_id'] ?? null);
    }
}

class Role extends Model
{
    protected string $table = 'roles';
    protected string $primaryKey = 'id';
    protected array $fillable = ['role_name'];

    public function permissions(): array
    {
        // Fetch permissions for this role
        $roleId = $this->attributes['id'];
        // Implementation depends on your permission system
        return [];
    }
}

class AuditLog extends Model
{
    protected string $table = 'audit_logs';
    protected string $primaryKey = 'id';
    protected array $fillable = [
        'user_id',
        'action',
        'ip_address'
    ];

    public function user(): ?User
    {
        return User::find($this->attributes['user_id'] ?? null);
    }
}
