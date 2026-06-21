<?php

namespace App\Services;

use App\Repositories\EmployeeRepository;
use App\Exceptions\ValidationException;
use App\Models\Employee;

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
