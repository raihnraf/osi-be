<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class ApiConflictException extends RuntimeException
{
    public function __construct(string $message = 'Conflict detected.')
    {
        parent::__construct($message);
    }
}
