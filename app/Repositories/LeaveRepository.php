<?php

namespace App\Repositories;

use App\Models\Leave;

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
