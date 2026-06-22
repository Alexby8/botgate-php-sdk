<?php

declare(strict_types=1);

namespace BotGate\Exception;

use Throwable;

/**
 * Thrown when the rate limit is exceeded (HTTP 429).
 */
final class RateLimitException extends BotGateException
{
    public function __construct(
        string $message,
        private readonly ?int $retryAfter = null,
        int $httpStatusCode = 429,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatusCode, $previous);
    }

    /**
     * Number of seconds to wait before retrying, if provided by the server.
     */
    public function retryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
