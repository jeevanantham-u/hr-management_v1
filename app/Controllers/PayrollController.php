<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\PayrollService;

class PayrollController extends Controller
{
    private PayrollService $payrollService;

    public function __construct()
    {
        parent::__construct();
        $this->payrollService = new PayrollService();
    }

    public function generate(Request $request)
    {
        $employeeId = $request->body('employee_id');
        $month = $request->body('month');
        $data = [
            'basic_salary' => $request->body('basic_salary'),
            'allowances' => $request->body('allowances', 0),
            'deductions' => $request->body('deductions', 0)
        ];

        try {
            $this->payrollService->generatePayroll($employeeId, $month, $data);
            $this->success(null, 'Payroll generated successfully', 201);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function getEmployeePayroll(Request $request)
    {
        $employeeId = $request->route('employee_id');

        try {
            $payroll = $this->payrollService->getEmployeePayroll($employeeId);
            $this->success($payroll, 'Employee payroll retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function getMonthPayroll(Request $request)
    {
        $month = $request->query('month');

        try {
            $payroll = $this->payrollService->getMonthPayroll($month);
            $this->success($payroll, 'Monthly payroll retrieved');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}
