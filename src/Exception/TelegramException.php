<?php

declare(strict_types=1);

namespace BotGate\Exception;

use Throwable;

/**
 * Thrown when Telegram itself returns an unsuccessful response ({"ok": false}).
 */
final class TelegramException extends BotGateException
{
    public function __construct(
        string $description,
        private readonly ?int $telegramErrorCode = null,
        int $httpStatusCode = 0,
        ?Throwable $previous = null,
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
}
