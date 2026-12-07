<?php

declare(strict_types=1);

namespace App\\Domains\\Identity\\Password\\Exceptions;

use RuntimeException;
use Throwable;

final class PasswordResetDeliveryException extends RuntimeException
{
    public function __construct(Throwable $previous)
    {
        parent::__construct('The password reset email could not be delivered.', 0, $previous);
    }
}
