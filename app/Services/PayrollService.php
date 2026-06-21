<?php

namespace App\Services;

use App\Repositories\PayrollRepository;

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
