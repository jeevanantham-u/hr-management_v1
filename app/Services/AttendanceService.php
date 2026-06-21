<?php

namespace App\Services;

use App\Repositories\AttendanceRepository;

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
