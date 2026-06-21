<?php

namespace App\Repositories;

use App\Models\Attendance;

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
