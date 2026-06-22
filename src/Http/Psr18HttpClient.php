<?php

declare(strict_types=1);

namespace BotGate\Http;

use BotGate\Exception\TransportException;
use GuzzleHttp\Psr7\MultipartStream;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Default {@see HttpClientInterface} implementation built on PSR-18 / PSR-17.
 */
final readonly class Psr18HttpClient implements HttpClientInterface
{
    private const JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
    ) {}

    public function send(HttpRequest $request): HttpResponse
    {
        $psrRequest = $this->buildRequest($request);

        try {
            $response = $this->client->sendRequest($psrRequest);
        } catch (ClientExceptionInterface $exception) {
            throw new TransportException(
                'HTTP transport error: '.$exception->getMessage(),
                previous: $exception,
            );
        }

        $headers = array_map(
            static fn (array $values): array => array_values($values),
            $response->getHeaders(),
        );

        return new HttpResponse(
            $response->getStatusCode(),
            $headers,
            $response->getBody(),
        );
    }

    private function buildRequest(HttpRequest $request): RequestInterface
    {
        $psrRequest = $this->requestFactory->createRequest($request->method, $request->uri);

        foreach ($request->headers as $name => $value) {
            $psrRequest = $psrRequest->withHeader($name, $value);
        }

        if ($request->json !== null) {
            return $this->withJsonBody($psrRequest, $request->json);
        }

        if ($request->multipart !== null) {
            return $this->withMultipartBody($psrRequest, $request->multipart);
        }

        return $psrRequest;
    }

    /**
     * @param  array<string,mixed>  $json
     */
    private function withJsonBody(RequestInterface $request, array $json): RequestInterface
    {
        $payload = $json === [] ? '{}' : json_encode($json, self::JSON_FLAGS);
        $body = $this->streamFactory->createStream($payload);

        return $request
            ->withHeader('Content-Type', 'application/json')
            ->withBody($body);
    }

    /**
     * @param  list<MultipartField>  $fields
     */
    private function withMultipartBody(RequestInterface $request, array $fields): RequestInterface
    {
        $elements = array_map(static fn (MultipartField $field): array => $field->toArray(), $fields);
        $body = new MultipartStream($elements);

        return $request
            ->withHeader('Content-Type', 'multipart/form-data; boundary='.$body->getBoundary())
            ->withBody($body);
    }
}
