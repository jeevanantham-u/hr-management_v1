<?php

namespace App\Services;

use App\Repositories\LeaveRepository;
use App\Exceptions\ValidationException;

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
