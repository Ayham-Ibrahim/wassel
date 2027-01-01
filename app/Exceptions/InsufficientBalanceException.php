<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The merchant does not hold enough points for the requested debit.
 */
class InsufficientBalanceException extends RuntimeException
{
    public function __construct(public readonly int $balance, public readonly int $required)
    {
        parent::__construct("Insufficient balance: {$balance} available, {$required} required.");
    }
}
