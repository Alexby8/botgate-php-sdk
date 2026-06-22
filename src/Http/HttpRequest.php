<?php

declare(strict_types=1);

namespace BotGate\Http;

/**
 * Transport-agnostic description of an outgoing HTTP request.
 *
 * Exactly one body representation is used: `json`, `multipart`, or neither.
 */
final readonly class HttpRequest
{
    /**
     * @param  array<string,string>  $headers
     * @param  array<string,mixed>|null  $json
     * @param  list<MultipartField>|null  $multipart
     */
    public function __construct(
        public string $method,
        public string $uri,
        public array $headers = [],
        public ?array $json = null,
        public ?array $multipart = null,
    ) {}

    /**
     * @param  array<string,string>  $headers
     */
    public static function get(string $uri, array $headers = []): self
    {
        return new self('GET', $uri, $headers);
    }

    /**
     * @param  array<string,mixed>  $json
     * @param  array<string,string>  $headers
     */
    public static function json(string $uri, array $json, array $headers = []): self
    {
        return new self('POST', $uri, $headers, json: $json);
    }

    /**
     * @param  list<MultipartField>  $multipart
     * @param  array<string,string>  $headers
     */
    public static function multipart(string $uri, array $multipart, array $headers = []): self
    {
        return new self('POST', $uri, $headers, multipart: $multipart);
    }
}
