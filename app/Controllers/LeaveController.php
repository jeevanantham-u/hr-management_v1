<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\LeaveService;
use App\Exceptions\ValidationException;

class LeaveController extends Controller
{
    private LeaveService $leaveService;

    public function __construct()
    {
        parent::__construct();
        $this->leaveService = new LeaveService();
    }

    public function apply(Request $request)
    {
        $data = [
            'employee_id' => $request->body('employee_id'),
            'leave_type_id' => $request->body('leave_type_id'),
            'start_date' => $request->body('start_date'),
            'end_date' => $request->body('end_date'),
            'reason' => $request->body('reason'),
            'status' => 'Pending'
        ];

        try {
            $this->leaveService->applyLeave($data);
            $this->success(null, 'Leave application submitted', 201);
        } catch (ValidationException $e) {
            $this->error('Validation failed', $e->errors(), 422);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function getEmployeeLeaves(Request $request)
    {
        $employeeId = $request->route('employee_id');

        try {
            $leaves = $this->leaveService->getEmployeeLeaves($employeeId);
            $this->success($leaves, 'Employee leaves retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function getPending(Request $request)
    {
        try {
            $leaves = $this->leaveService->getPendingLeaves();
            $this->success($leaves, 'Pending leaves retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function approve(Request $request)
    {
        $leaveId = $request->route('leave_id');
        $approvedBy = $_SERVER['AUTH_USER']['id'] ?? null;

        try {
            $this->leaveService->approveLeave($leaveId, $approvedBy);
            $this->success(null, 'Leave approved successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function reject(Request $request)
    {
        $leaveId = $request->route('leave_id');

        try {
            $this->leaveService->rejectLeave($leaveId);
            $this->success(null, 'Leave rejected successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}
