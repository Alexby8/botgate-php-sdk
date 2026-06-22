<?php

declare(strict_types=1);

namespace BotGate\Http;

/**
 * Decorator adding retry with exponential backoff for transient statuses.
 *
 * Honours the `Retry-After` header when present, otherwise applies
 * `baseDelayMs * 2^attempt` backoff.
 */
final readonly class RetryHttpClient implements HttpClientInterface
{
    private const DEFAULT_RETRYABLE_STATUSES = [429, 502, 503, 504];

    /**
     * @param  list<int>  $retryableStatuses
     */
    public function __construct(
        private HttpClientInterface $inner,
        private int $maxRetries = 3,
        private int $baseDelayMs = 500,
        private SleeperInterface $sleeper = new UsleepSleeper,
        private array $retryableStatuses = self::DEFAULT_RETRYABLE_STATUSES,
    ) {}

    public function send(HttpRequest $request): HttpResponse
    {
        $attempt = 0;

        while (true) {
            $response = $this->inner->send($request);

            if (! $this->shouldRetry($response, $attempt)) {
                return $response;
            }

            $this->sleeper->sleep($this->delayFor($response, $attempt));
            $attempt++;
        }
    }

    private function shouldRetry(HttpResponse $response, int $attempt): bool
    {
        return $attempt < $this->maxRetries
            && in_array($response->statusCode, $this->retryableStatuses, true);
    }

    private function delayFor(HttpResponse $response, int $attempt): int
    {
        $retryAfter = $this->retryAfterMs($response);
        if ($retryAfter !== null) {
            return $retryAfter;
        }

        return (int) ($this->baseDelayMs * (2 ** $attempt));
    }

    private function retryAfterMs(HttpResponse $response): ?int
    {
        $header = $response->header('Retry-After');

        if ($header === null || ! ctype_digit($header)) {
            return null;
        }

        return (int) $header * 1000;
    }
}
