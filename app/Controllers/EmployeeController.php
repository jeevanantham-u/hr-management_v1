<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\EmployeeService;
use App\Exceptions\ValidationException;

class EmployeeController extends Controller
{
    private EmployeeService $employeeService;

    public function __construct()
    {
        parent::__construct();
        $this->employeeService = new EmployeeService();
    }

    public function index(Request $request)
    {
        $page = (int)$request->query('page', 1);
        $perPage = (int)$request->query('per_page', 15);

        try {
            $employees = $this->employeeService->getAllEmployees($page, $perPage);
            $total = $this->employeeService->getTotalEmployees();

            $this->respondWithPagination(
                array_map(fn($emp) => $emp->toArray(), $employees),
                $total,
                $page,
                $perPage,
                'Employees retrieved successfully'
            );
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function show(Request $request)
    {
        $id = $request->route('id');

        try {
            $employee = $this->employeeService->getEmployee($id);

            if (!$employee) {
                $this->error('Employee not found', null, 404);
            }

            $this->success($employee->toArray(), 'Employee retrieved successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function store(Request $request)
    {
        $data = [
            'first_name' => $request->body('first_name'),
            'last_name' => $request->body('last_name'),
            'email' => $request->body('email'),
            'phone' => $request->body('phone'),
            'dob' => $request->body('dob'),
            'gender' => $request->body('gender'),
            'joining_date' => $request->body('joining_date'),
            'department_id' => $request->body('department_id'),
            'designation' => $request->body('designation'),
            'manager_id' => $request->body('manager_id'),
            'salary' => $request->body('salary'),
            'address' => $request->body('address'),
            'status' => 'Active'
        ];

        try {
            $employee = $this->employeeService->createEmployee($data);
            $this->success($employee->toArray(), 'Employee created successfully', 201);
        } catch (ValidationException $e) {
            $this->error('Validation failed', $e->errors(), 422);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function update(Request $request)
    {
        $id = $request->route('id');
        $data = array_filter($request->body());

        try {
            $updated = $this->employeeService->updateEmployee($id, $data);

            if (!$updated) {
                $this->error('Employee not found', null, 404);
            }

            $employee = $this->employeeService->getEmployee($id);
            $this->success($employee->toArray(), 'Employee updated successfully');
        } catch (ValidationException $e) {
            $this->error('Validation failed', $e->errors(), 422);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function destroy(Request $request)
    {
        $id = $request->route('id');

        try {
            $deleted = $this->employeeService->deleteEmployee($id);

            if (!$deleted) {
                $this->error('Employee not found', null, 404);
            }

            $this->success(null, 'Employee deleted successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }

    public function search(Request $request)
    {
        $query = $request->query('q');

        if (!$query) {
            $this->error('Search query is required', null, 400);
        }

        try {
            $results = $this->employeeService->searchEmployees($query);
            $this->success($results, 'Search completed successfully');
        } catch (\Exception $e) {
            $this->error($e->getMessage(), null, 500);
        }
    }
}
