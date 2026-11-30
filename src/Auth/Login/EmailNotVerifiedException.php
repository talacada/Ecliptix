<?php

declare(strict_types=1);

namespace App\Auth\Login;

use App\Support\Exception\DomainException;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;
use Symfony\Component\HttpKernel\Attribute\WithLogLevel;

#[WithHttpStatus(Response::HTTP_UNAUTHORIZED)]
#[WithLogLevel(LogLevel::NOTICE)]
class EmailNotVerifiedException extends DomainException
{
    public function __construct(string $message = 'Email is not verified')
    {
        parent::__construct($message);
    }
}
