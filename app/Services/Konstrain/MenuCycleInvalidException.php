<?php

namespace App\Services\Konstrain;

use RuntimeException;

class MenuCycleInvalidException extends RuntimeException
{
    /**
     * @param  array<int, string>  $errors
     */
    public function __construct(
        string $message,
        public readonly array $errors = [],
    ) {
        parent::__construct($message, 422);
    }
}
