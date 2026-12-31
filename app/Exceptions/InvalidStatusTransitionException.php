<?php

namespace App\Exceptions;

use App\Enums\ServiceRequestStatus;
use RuntimeException;

/**
 * Thrown when a workflow tries to move a request to a status its current status does not allow.
 */
class InvalidStatusTransitionException extends RuntimeException
{
    public function __construct(public readonly ServiceRequestStatus $from, public readonly ServiceRequestStatus $to)
    {
        parent::__construct("Cannot move a service request from [{$from->value}] to [{$to->value}].");
    }
}
