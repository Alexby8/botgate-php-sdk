<?php

declare(strict_types=1);

namespace BotGate\Http;

use Psr\Http\Message\StreamInterface;

/**
 * Transport-agnostic description of an HTTP response.
 */
final readonly class HttpResponse
{
    /**
     * @param  array<string,list<string>>  $headers
     */
    public function __construct(
        public int $statusCode,
        public array $headers,
        public StreamInterface $body,
    ) {}

    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    /**
     * First value of a header, matched case-insensitively.
     */
    public function header(string $name): ?string
    {
        $needle = strtolower($name);

        foreach ($this->headers as $key => $values) {
            if (strtolower($key) === $needle) {
                return $values[0] ?? null;
            }
        }

        return null;
    }

    /**
     * Full body as a string, rewinding the stream when possible.
     */
    public function bodyContents(): string
    {
        if ($this->body->isSeekable()) {
            $this->body->rewind();
        }

        return $this->body->getContents();
    }
}
