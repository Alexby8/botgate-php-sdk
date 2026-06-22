<?php

declare(strict_types=1);

namespace BotGate;

use BotGate\DTO\Response;
use BotGate\Exception\BlockedMethodException;
use BotGate\Http\HttpClientInterface;
use BotGate\Http\HttpRequest;
use BotGate\Http\MultipartField;
use Psr\Http\Message\StreamInterface;

/**
 * Client scoped to a single bot, identified by its public id.
 */
final readonly class BotClient
{
    /**
     * @var list<string> Lowercased method names that must never reach BotGate.
     */
    private const BLOCKED_METHODS = ['getupdates'];

    public function __construct(
        private string $botPublicId,
        private Config $config,
        private HttpClientInterface $http,
        private ResponseHandler $responseHandler,
    ) {}

    /**
     * Call a Telegram Bot API method with a JSON body.
     *
     * @param  array<string,mixed>  $params
     */
    public function call(string $method, array $params = []): Response
    {
        $this->guardMethod($method);

        $request = HttpRequest::json($this->methodUri($method), $params, $this->authHeaders());

        return $this->responseHandler->handle($this->http->send($request));
    }

    /**
     * Call a Telegram Bot API method with a multipart/form-data body (file uploads).
     *
     * @param  list<MultipartField>  $fields
     */
    public function callMultipart(string $method, array $fields): Response
    {
        $this->guardMethod($method);

        $request = HttpRequest::multipart($this->methodUri($method), $fields, $this->authHeaders());

        return $this->responseHandler->handle($this->http->send($request));
    }

    /**
     * Download a file by its Telegram `file_path` as a binary stream.
     */
    public function downloadFile(string $filePath): StreamInterface
    {
        $request = HttpRequest::get($this->fileUri($filePath), $this->authHeaders());
        $response = $this->http->send($request);

        $this->responseHandler->ensureSuccessful($response);

        return $response->body;
    }

    private function guardMethod(string $method): void
    {
        if (in_array(strtolower($method), self::BLOCKED_METHODS, true)) {
            throw new BlockedMethodException(
                sprintf('Method "%s" is blocked by BotGate; use a webhook instead.', $method),
            );
        }
    }

    private function methodUri(string $method): string
    {
        return sprintf('%s/api/v1/bots/%s/%s', $this->config->normalizedBaseUrl(), $this->botPublicId, $method);
    }

    private function fileUri(string $filePath): string
    {
        $segments = explode('/', ltrim($filePath, '/'));
        $encoded = implode('/', array_map('rawurlencode', $segments));

        return sprintf('%s/api/v1/bots/%s/files/%s', $this->config->normalizedBaseUrl(), $this->botPublicId, $encoded);
    }

    /**
     * @return array<string,string>
     */
    private function authHeaders(): array
    {
        return [
            'Authorization' => $this->config->authorizationHeader(),
            'Accept' => 'application/json',
        ];
    }
}
