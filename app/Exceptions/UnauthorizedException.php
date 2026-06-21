<?php

namespace App\Exceptions;

class UnauthorizedException extends \Exception
{
    public function __construct(string $message = "Unauthorized access")
    {
        parent::__construct($message);
    }
}
