<?php

declare(strict_types=1);

namespace BotGate;

use BotGate\DTO\Response;
use BotGate\Exception\BotGateException;
use BotGate\Exception\BotNotFoundException;
use BotGate\Exception\ForbiddenException;
use BotGate\Exception\RateLimitException;
use BotGate\Exception\TelegramException;
use BotGate\Exception\UnauthorizedException;
use BotGate\Http\HttpResponse;

/**
 * Translates raw HTTP responses into a {@see Response} DTO or a typed exception.
 */
final class ResponseHandler
{
    /**
     * Parse a JSON method response, throwing on any error.
     */
    public function handle(HttpResponse $response): Response
    {
        $this->ensureSuccessful($response);

        $data = $this->decode($response);

        if (($data['ok'] ?? false) === false) {
            throw $this->telegramError($data, $response->statusCode);
        }

        return Response::fromArray($data);
    }

    /**
     * Throw on HTTP errors without reading successful binary responses.
     */
    public function ensureSuccessful(HttpResponse $response): void
    {
        if ($response->isSuccessful()) {
            return;
        }

        $status = $response->statusCode;
        $decoded = json_decode($response->bodyContents(), true);
        /** @var array<string,mixed> $data */
        $data = is_array($decoded) ? $decoded : [];

        // BotGate wraps unsuccessful Telegram method responses in HTTP 400.
        if ($status === 400
            && ($data['ok'] ?? null) === false
            && is_int($data['error_code'] ?? null)
            && $data['error_code'] > 0) {
            throw $this->telegramError($data, $status);
        }

        $message = $this->errorMessage($data, $status);

        throw match ($status) {
            401 => new UnauthorizedException($message, $status),
            403 => new ForbiddenException($message, $status),
            404 => new BotNotFoundException($message, $status),
            429 => new RateLimitException($message, $this->retryAfter($response), $status),
            default => new BotGateException($message, $status),
        };
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function telegramError(array $data, int $statusCode): TelegramException
    {
        $description = $this->stringField($data, 'description')
            ?? $this->stringField($data, 'error')
            ?? 'Telegram returned an unsuccessful response.';

        $errorCode = isset($data['error_code']) && is_numeric($data['error_code'])
            ? (int) $data['error_code']
            : null;

        /** @var array<string,mixed> $parameters */
        $parameters = is_array($data['parameters'] ?? null) ? $data['parameters'] : [];

        return new TelegramException($description, $errorCode, $statusCode, parameters: $parameters);
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function stringField(array $data, string $key): ?string
    {
        return isset($data[$key]) && is_scalar($data[$key]) ? (string) $data[$key] : null;
    }

    /**
     * @return array<string,mixed>
     */
    private function decode(HttpResponse $response): array
    {
        $decoded = json_decode($response->bodyContents(), true);

        if (! is_array($decoded)) {
            throw new BotGateException(
                'Failed to decode BotGate response as JSON.',
                $response->statusCode,
            );
        }

        /** @var array<string,mixed> $decoded */
        return $decoded;
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function errorMessage(array $data, int $statusCode): string
    {
        foreach (['error', 'description', 'message'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                return $data[$key];
            }
        }

        return sprintf('BotGate request failed with HTTP %d.', $statusCode);
    }

    private function retryAfter(HttpResponse $response): ?int
    {
        $header = $response->header('Retry-After');

        return $header !== null && ctype_digit($header) ? (int) $header : null;
    }
}
