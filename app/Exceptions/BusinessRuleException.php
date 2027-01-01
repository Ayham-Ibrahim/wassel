<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A request that breaks a business rule (e.g. offering on a closed request). Rendered as the
 * standard error envelope with a stable machine-readable errors.code for the apps.
 */
class BusinessRuleException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context  Extra fields merged into the response errors.
     */
    public function __construct(string $message, public readonly string $errorCode, public readonly int $status = 409, public readonly array $context = [])
    {
        parent::__construct($message);
    }
}
