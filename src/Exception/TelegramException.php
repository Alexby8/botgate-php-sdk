<?php

declare(strict_types=1);

namespace BotGate\Exception;

use Throwable;

/**
 * Thrown when Telegram itself returns an unsuccessful response ({"ok": false}).
 */
final class TelegramException extends BotGateException
{
    /**
     * @param  array<string,mixed>  $parameters
     */
    public function __construct(
        string $description,
        private readonly ?int $telegramErrorCode = null,
        int $httpStatusCode = 0,
        ?Throwable $previous = null,
        private readonly array $parameters = [],
    ) {
        parent::__construct($description, $httpStatusCode, $previous);
    }

    /**
     * The Telegram `error_code` field, when present.
     */
    public function telegramErrorCode(): ?int
    {
        return $this->telegramErrorCode;
    }

    /**
     * The Telegram `parameters` object, including any unknown fields.
     *
     * @return array<string,mixed>
     */
    public function parameters(): array
    {
        return $this->parameters;
    }

    /**
     * Seconds to wait, or null when `retry_after` is absent or invalid.
     */
    public function retryAfter(): ?int
    {
        $seconds = $this->parameters['retry_after'] ?? null;

        return is_int($seconds) && $seconds >= 0 ? $seconds : null;
    }
}
