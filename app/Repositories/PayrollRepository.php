<?php

namespace App\Repositories;

use App\Models\Payroll;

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
