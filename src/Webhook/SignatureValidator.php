<?php

declare(strict_types=1);

namespace BotGate\Webhook;

use BotGate\Exception\InvalidSignatureException;

/**
 * Verifies the `X-BotGate-Signature` header of incoming webhook requests.
 *
 * The signature is HMAC-SHA256 of the raw request body keyed by the bot's
 * webhook secret, compared in constant time.
 */
final readonly class SignatureValidator
{
    private const ALGORITHM = 'sha256';

    public function __construct(private string $secret) {}

    /**
     * Whether the provided signature matches the raw body.
     */
    public function isValid(string $rawBody, string $signature): bool
    {
        if ($signature === '') {
            return false;
        }

        $expected = hash_hmac(self::ALGORITHM, $rawBody, $this->secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Assert the signature, throwing when verification fails.
     *
     * @throws InvalidSignatureException
     */
    public function validate(string $rawBody, string $signature): void
    {
        if (! $this->isValid($rawBody, $signature)) {
            throw new InvalidSignatureException('Invalid BotGate webhook signature.');
        }
    }
}
