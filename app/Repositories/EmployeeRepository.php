<?php

namespace App\Repositories;

use App\Models\Employee;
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
