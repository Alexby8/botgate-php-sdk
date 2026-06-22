<?php

declare(strict_types=1);

namespace BotGate\DTO;

/**
 * Decoded Telegram Bot API response, returned as-is by BotGate.
 */
final readonly class Response
{
    /**
     * @param  array<string,mixed>  $raw
     */
    public function __construct(
        public bool $ok,
        public mixed $result = null,
        public ?string $description = null,
        public ?int $errorCode = null,
        public array $raw = [],
    ) {}

    /**
     * @param  array<string,mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $description = isset($data['description']) && is_scalar($data['description'])
            ? (string) $data['description']
            : null;

        $errorCode = isset($data['error_code']) && is_numeric($data['error_code'])
            ? (int) $data['error_code']
            : null;

        return new self(
            ok: (bool) ($data['ok'] ?? false),
            result: $data['result'] ?? null,
            description: $description,
            errorCode: $errorCode,
            raw: $data,
        );
    }
}
