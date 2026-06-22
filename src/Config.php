<?php

declare(strict_types=1);

namespace BotGate;

use BotGate\Exception\BotGateException;

/**
 * Immutable SDK configuration.
 */
final readonly class Config
{
    public const DEFAULT_BASE_URL = 'https://bot-gate.ru';

    public function __construct(
        public string $apiKey,
        public string $baseUrl = self::DEFAULT_BASE_URL,
        public float $timeout = 30.0,
        public int $maxRetries = 3,
        public int $retryBaseDelayMs = 500,
    ) {
        if ($apiKey === '') {
            throw new BotGateException('BotGate API key must not be empty.');
        }

        if ($maxRetries < 0) {
            throw new BotGateException('maxRetries must not be negative.');
        }

        if ($retryBaseDelayMs < 0) {
            throw new BotGateException('retryBaseDelayMs must not be negative.');
        }
    }

    /**
     * Base URL without a trailing slash.
     */
    public function normalizedBaseUrl(): string
    {
        return rtrim($this->baseUrl, '/');
    }

    /**
     * Value for the `Authorization` header.
     */
    public function authorizationHeader(): string
    {
        return 'Bearer '.$this->apiKey;
    }
}
