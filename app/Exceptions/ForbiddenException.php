<?php

namespace App\Exceptions;

class ForbiddenException extends \Exception
{
    public function __construct(string $message = "Access forbidden")
    {
        parent::__construct($message);
    }
}
