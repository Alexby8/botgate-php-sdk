<?php

declare(strict_types=1);

namespace BotGate\Exception;

use RuntimeException;
use Throwable;

/**
 * Base class for every exception raised by the SDK.
 */
class BotGateException extends RuntimeException implements BotGateExceptionInterface
{
    public function __construct(
        string $message,
        private readonly int $httpStatusCode = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatusCode, $previous);
    }

    public function httpStatusCode(): int
    {
        return $this->httpStatusCode;
    }
}
