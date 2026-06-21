<?php

namespace App\Exceptions;

class ValidationException extends \Exception
{
    private array $errors;

    public function __construct(array $errors, string $message = "Validation failed")
    {
        $this->errors = $errors;
        parent::__construct($message);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}

class UnauthorizedException extends \Exception
{
    public function __construct(string $message = "Unauthorized access")
    {
        parent::__construct($message);
    }
}

class DatabaseException extends \Exception
{
    public function __construct(string $message = "Database error occurred")
    {
        parent::__construct($message);
    }
}

class ResourceNotFoundException extends \Exception
{
    public function __construct(string $resource = "Resource", string $id = null)
    {
        $message = "$resource not found";
        if ($id) {
            $message .= " (ID: $id)";
        }
        parent::__construct($message);
    }
}

class ForbiddenException extends \Exception
{
    public function __construct(string $message = "Access forbidden")
    {
        parent::__construct($message);
    }
}
