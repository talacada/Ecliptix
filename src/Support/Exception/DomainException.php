<?php

declare(strict_types=1);

namespace App\Support\Exception;

use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;
use Symfony\Component\HttpKernel\Attribute\WithLogLevel;
use Throwable;

/**
 * Base domain exception representing a business rule violation.
 * Defaults to HTTP 422.
 *
 * Child exceptions automatically inherit the HTTP 422 status unless
 * they override it with their own #[WithHttpStatus(...)] attribute.
 */
#[WithHttpStatus(Response::HTTP_UNPROCESSABLE_ENTITY)]
#[WithLogLevel(LogLevel::INFO)]
abstract class DomainException extends \DomainException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
