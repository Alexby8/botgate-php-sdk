<?php

declare(strict_types=1);

namespace BotGate\Tests;

use BotGate\Exception\BotGateException;
use BotGate\Exception\BotGateExceptionInterface;
use BotGate\Exception\BotNotFoundException;
use BotGate\Exception\ForbiddenException;
use BotGate\Exception\RateLimitException;
use BotGate\Exception\TelegramException;
use BotGate\Exception\UnauthorizedException;
use BotGate\Http\HttpResponse;
use BotGate\ResponseHandler;
use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ResponseHandlerTest extends TestCase
{
    public function test_successful_response_is_preserved(): void
    {
        $body = ['ok' => true, 'result' => ['message_id' => 42]];
        $response = (new ResponseHandler)->handle($this->response(200, $body));

        self::assertTrue($response->ok);
        self::assertSame($body['result'], $response->result);
        self::assertSame($body, $response->raw);
    }

    #[DataProvider('telegramErrors')]
    public function test_telegram_errors_preserve_codes_and_parameters(int $status, int $code): void
    {
        $parameters = ['retry_after' => 12, 'migrate_to_chat_id' => -1001234567890, 'future_field' => ['value' => true]];
        $error = $this->error($status, [
            'ok' => false, 'error_code' => $code, 'description' => 'Telegram rejected the request',
            'parameters' => $parameters,
        ]);

        self::assertInstanceOf(TelegramException::class, $error);
        self::assertInstanceOf(BotGateExceptionInterface::class, $error);
        self::assertSame('Telegram rejected the request', $error->getMessage());
        self::assertSame($status, $error->httpStatusCode());
        self::assertSame($status, $error->getCode());
        self::assertSame($code, $error->telegramErrorCode());
        self::assertSame($parameters, $error->parameters());
        self::assertSame(12, $error->retryAfter());
    }

    public static function telegramErrors(): iterable
    {
        yield 'Telegram limit over HTTP 400' => [400, 429];
        yield 'invalid parameters' => [400, 400];
        yield 'bot blocked by recipient' => [400, 403];
        yield 'legacy unsuccessful JSON over HTTP 200' => [200, 429];
    }

    #[DataProvider('retryParameters')]
    public function test_retry_after_requires_a_non_negative_json_integer(mixed $parameters, ?int $expected): void
    {
        $error = $this->error(400, ['ok' => false, 'error_code' => 429, 'parameters' => $parameters]);

        self::assertInstanceOf(TelegramException::class, $error);
        self::assertSame(is_array($parameters) ? $parameters : [], $error->parameters());
        self::assertSame($expected, $error->retryAfter());
    }

    public static function retryParameters(): iterable
    {
        yield 'positive' => [['retry_after' => 12], 12];
        yield 'zero' => [['retry_after' => 0], 0];
        yield 'missing field' => [[], null];
        yield 'null parameters' => [null, null];
        yield 'malformed parameters' => ['invalid', null];
        yield 'null delay' => [['retry_after' => null], null];
        yield 'negative' => [['retry_after' => -1], null];
        yield 'string' => [['retry_after' => '12'], null];
        yield 'float' => [['retry_after' => 1.5], null];
        yield 'boolean' => [['retry_after' => true], null];
        yield 'array' => [['retry_after' => []], null];
        yield 'integer overflow' => [['retry_after' => 1e30], null];
    }

    #[DataProvider('botGateStatuses')]
    public function test_botgate_statuses_keep_priority_over_telegram_fields(int $status, string $class): void
    {
        $error = $this->error($status, [
            'ok' => false, 'error' => 'BotGate error', 'description' => 'Telegram error',
            'error_code' => 429, 'parameters' => ['retry_after' => 99],
        ], ['retry-after' => ['18']]);

        self::assertSame($class, $error::class);
        self::assertSame('BotGate error', $error->getMessage());
        self::assertSame($status, $error->httpStatusCode());
        if ($error instanceof RateLimitException) {
            self::assertSame(18, $error->retryAfter());
        }
    }

    public static function botGateStatuses(): iterable
    {
        yield [401, UnauthorizedException::class];
        yield [403, ForbiddenException::class];
        yield [404, BotNotFoundException::class];
        yield [429, RateLimitException::class];
        yield [502, BotGateException::class];
    }

    #[DataProvider('nonTelegramBodies')]
    public function test_http_400_requires_a_structured_telegram_error(array $body): void
    {
        $error = $this->error(400, $body);

        self::assertSame(BotGateException::class, $error::class);
        self::assertSame(400, $error->httpStatusCode());
    }

    public static function nonTelegramBodies(): iterable
    {
        yield 'BotGate error' => [['ok' => false, 'error' => 'Invalid request']];
        yield 'missing ok' => [['error_code' => 429]];
        yield 'successful JSON with HTTP error' => [['ok' => true, 'error_code' => 429]];
        yield 'non-boolean ok' => [['ok' => 0, 'error_code' => 429]];
        yield 'string code' => [['ok' => false, 'error_code' => '429']];
        yield 'float code' => [['ok' => false, 'error_code' => 429.5]];
        yield 'invalid code' => [['ok' => false, 'error_code' => 0]];
    }

    public function test_error_message_survives_a_non_seekable_stream(): void
    {
        $error = $this->error(400, ['message' => 'Invalid request']);

        self::assertSame('Invalid request', $error->getMessage());
    }

    #[DataProvider('invalidJson')]
    public function test_invalid_json_has_a_generic_error(int $status, string $body, string $message): void
    {
        try {
            (new ResponseHandler)->handle(new HttpResponse($status, [], new NoSeekStream(Utils::streamFor($body))));
            self::fail('An exception was expected.');
        } catch (BotGateException $error) {
            self::assertSame(BotGateException::class, $error::class);
            self::assertSame($status, $error->httpStatusCode());
            self::assertSame($message, $error->getMessage());
        }
    }

    public static function invalidJson(): iterable
    {
        yield [400, '<html>Error</html>', 'BotGate request failed with HTTP 400.'];
        yield [400, 'null', 'BotGate request failed with HTTP 400.'];
        yield [200, '{', 'Failed to decode BotGate response as JSON.'];
    }

    public function test_missing_parameters_do_not_use_the_description_or_http_header_as_a_delay(): void
    {
        $error = $this->error(400, [
            'ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests: retry after 12',
        ], ['Retry-After' => ['18']]);

        self::assertInstanceOf(TelegramException::class, $error);
        self::assertSame([], $error->parameters());
        self::assertNull($error->retryAfter());
    }

    public function test_legacy_constructor_arguments_are_compatible(): void
    {
        $previous = new RuntimeException('Previous');
        $error = new TelegramException('Description', 429, 400, $previous);

        self::assertSame($previous, $error->getPrevious());
        self::assertSame([], $error->parameters());
        self::assertNull($error->retryAfter());
    }

    private function response(int $status, array $body, array $headers = []): HttpResponse
    {
        return new HttpResponse($status, $headers, new NoSeekStream(Utils::streamFor(json_encode($body, JSON_THROW_ON_ERROR))));
    }

    private function error(int $status, array $body, array $headers = []): BotGateException
    {
        try {
            (new ResponseHandler)->handle($this->response($status, $body, $headers));
        } catch (BotGateException $error) {
            return $error;
        }

        self::fail('An exception was expected.');
    }
}
