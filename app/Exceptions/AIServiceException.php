<?php

namespace App\Exceptions;

use RuntimeException;

class AIServiceException extends RuntimeException
{
    public function __construct(string $message, public int $status = 500, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
