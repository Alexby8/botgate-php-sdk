<?php

declare(strict_types=1);

namespace BotGate;

use BotGate\Http\HttpClientInterface;
use BotGate\Http\Psr18HttpClient;
use BotGate\Http\RetryHttpClient;
use GuzzleHttp\Client as GuzzleClient;
use Http\Discovery\Psr17FactoryDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Entry point and factory for per-bot clients.
 */
final readonly class Client
{
    private ResponseHandler $responseHandler;

    public function __construct(
        private Config $config,
        private HttpClientInterface $http,
    ) {
        $this->responseHandler = new ResponseHandler;
    }

    /**
     * Build a client with sensible defaults (Guzzle transport + retry/backoff).
     */
    public static function create(string $apiKey, ?string $baseUrl = null): self
    {
        $config = new Config($apiKey, $baseUrl ?? Config::DEFAULT_BASE_URL);

        return self::fromConfig($config);
    }

    public static function fromConfig(Config $config): self
    {
        return new self($config, self::defaultHttpClient($config));
    }

    public function bot(string $botPublicId): BotClient
    {
        return new BotClient($botPublicId, $this->config, $this->http, $this->responseHandler);
    }

    public function config(): Config
    {
        return $this->config;
    }

    private static function defaultHttpClient(Config $config): HttpClientInterface
    {
        $psr18 = new Psr18HttpClient(
            self::defaultPsr18Client($config),
            self::requestFactory(),
            self::streamFactory(),
        );

        return new RetryHttpClient($psr18, $config->maxRetries, $config->retryBaseDelayMs);
    }

    private static function defaultPsr18Client(Config $config): ClientInterface
    {
        return new GuzzleClient([
            'timeout' => $config->timeout,
            'http_errors' => false,
        ]);
    }

    private static function requestFactory(): RequestFactoryInterface
    {
        return Psr17FactoryDiscovery::findRequestFactory();
    }

    private static function streamFactory(): StreamFactoryInterface
    {
        return Psr17FactoryDiscovery::findStreamFactory();
    }
}
