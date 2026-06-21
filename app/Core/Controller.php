<?php

namespace App\Core;

class Controller
{
    protected Request $request;

    public function __construct()
    {
        $this->request = app('request');
    }

    protected function success(
        $data = null,
        string $message = 'Operation successful',
        int $statusCode = 200
    ): void {
        http_response_code($statusCode);

        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);

        exit;
    }

    protected function error(
        string $message = 'An error occurred',
        $errors = null,
        int $statusCode = 400
    ): void {
        http_response_code($statusCode);

        $response = [
            'success' => false,
            'message' => $message
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        echo json_encode($response);

        exit;
    }

    protected function validate(array $data, array $rules): array
    {
        $validator = new Validator($rules);
        return $validator->validate($data);
    }

    protected function respondWithPagination(
        array $items,
        int $total,
        int $page,
        int $perPage,
        string $message = 'Data retrieved successfully'
    ): void {
        $lastPage = ceil($total / $perPage);

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $items,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => $lastPage,
                'from' => (($page - 1) * $perPage) + 1,
                'to' => min($page * $perPage, $total)
            ]
        ]);

        exit;
    }
}
