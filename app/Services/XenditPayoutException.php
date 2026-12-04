<?php

namespace App\Services;

use RuntimeException;

class XenditPayoutException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $definitiveFailure)
    {
        parent::__construct($message);
    }
}
