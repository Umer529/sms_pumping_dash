<?php

namespace App\Exceptions;

use Exception;

class AllocationLimitReached extends Exception
{
    public function __construct(
        public int $requested,
        public int $given,
        ?string $message = null
    ) {
        parent::__construct($message ?? "Requested $requested but only $given available.");
    }
}
