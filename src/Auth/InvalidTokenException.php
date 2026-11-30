<?php

declare(strict_types=1);

namespace App\Auth;

use App\Support\Exception\DomainException;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;
use Symfony\Component\HttpKernel\Attribute\WithLogLevel;

#[WithHttpStatus(Response::HTTP_UNPROCESSABLE_ENTITY)]
#[WithLogLevel(LogLevel::WARNING)]
class InvalidTokenException extends DomainException
{
    public function __construct(string $message = 'Invalid or expired token.')
    {
        parent::__construct($message);
    }
}
