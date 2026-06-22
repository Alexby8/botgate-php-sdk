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
     * Throw a typed exception when the response carries a BotGate-level error.
     */
    public function ensureSuccessful(HttpResponse $response): void
    {
        if ($response->isSuccessful()) {
            return;
        }

        $status = $response->statusCode;
        $message = $this->errorMessage($response);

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

        return new TelegramException($description, $errorCode, $statusCode);
    }

    /**
     * @param array<string,mixed> $data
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

    private function errorMessage(HttpResponse $response): string
    {
        $decoded = json_decode($response->bodyContents(), true);

        if (is_array($decoded)) {
            foreach (['error', 'description', 'message'] as $key) {
                if (isset($decoded[$key]) && is_string($decoded[$key])) {
                    return $decoded[$key];
                }
            }
        }

        return sprintf('BotGate request failed with HTTP %d.', $response->statusCode);
    }

    private function retryAfter(HttpResponse $response): ?int
    {
        $header = $response->header('Retry-After');

        return $header !== null && ctype_digit($header) ? (int) $header : null;
    }
}
