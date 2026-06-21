<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\AttendanceService;

class AttendanceController extends Controller
{
    private AttendanceService $attendanceService;

    public function __construct()
    {
        parent::__construct();
        $this->attendanceService = new AttendanceService();
    }

    public function checkIn(Request $request)
    {
        $employeeId = $request->body('employee_id');

        try {
            $attendance = $this->attendanceService->checkIn($employeeId);
            $this->success($attendance, 'Check-in successful', 201);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 400);
        }
    }

    public function checkOut(Request $request)
    {
        $employeeId = $request->body('employee_id');

        try {
            $attendance = $this->attendanceService->checkOut($employeeId);
            $this->success($attendance, 'Check-out successful');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 400);
        }
    }

    public function getEmployeeAttendance(Request $request)
    {
        $employeeId = $request->route('employee_id');
        $month = $request->query('month');

        try {
            $attendance = $this->attendanceService->getEmployeeAttendance($employeeId, $month);
            $this->success($attendance, 'Attendance records retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}
