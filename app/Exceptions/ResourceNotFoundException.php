<?php

namespace App\Exceptions;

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
