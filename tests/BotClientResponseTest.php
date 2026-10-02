<?php

declare(strict_types=1);

namespace BotGate\Tests;

use BotGate\Client;
use BotGate\Config;
use BotGate\Exception\BotNotFoundException;
use BotGate\Exception\RateLimitException;
use BotGate\Exception\TelegramException;
use BotGate\Http\HttpClientInterface;
use BotGate\Http\HttpResponse;
use BotGate\Http\MultipartField;
use BotGate\Http\RetryHttpClient;
use BotGate\Http\SleeperInterface;
use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;

final class BotClientResponseTest extends TestCase
{
    #[DataProvider('requestFormats')]
    public function test_telegram_limit_is_exposed_without_automatic_retry(bool $multipart): void
    {
        $response = new HttpResponse(400, [], new NoSeekStream(Utils::streamFor(
            '{"ok":false,"error_code":429,"description":"Too Many Requests","parameters":{"retry_after":12}}',
        )));
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())->method('send')->willReturn($response);
        $sleeper = $this->createMock(SleeperInterface::class);
        $sleeper->expects(self::never())->method('sleep');
        $client = new Client(new Config('test-key'), new RetryHttpClient($http, sleeper: $sleeper));

        try {
            $bot = $client->bot('test-bot');
            if ($multipart) {
                $bot->callMultipart('sendDocument', [MultipartField::file('document', 'Test contents', 'test.txt')]);
            } else {
                $bot->call('sendMessage', ['chat_id' => 123, 'text' => 'Test']);
            }
            self::fail('A TelegramException was expected.');
        } catch (TelegramException $error) {
            self::assertSame(400, $error->httpStatusCode());
            self::assertSame(429, $error->telegramErrorCode());
            self::assertSame(12, $error->retryAfter());
        }
    }

    public static function requestFormats(): iterable
    {
        yield 'JSON' => [false];
        yield 'multipart' => [true];
    }

    public function test_botgate_limit_keeps_existing_http_retries(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::exactly(4))->method('send')->willReturnCallback(
            static fn (): HttpResponse => new HttpResponse(429, ['Retry-After' => ['2']], Utils::streamFor('{"ok":false,"error":"Limit"}')),
        );
        $sleeper = $this->createMock(SleeperInterface::class);
        $sleeper->expects(self::exactly(3))->method('sleep')->with(2000);
        $client = new Client(new Config('test-key'), new RetryHttpClient($http, sleeper: $sleeper));

        try {
            $client->bot('test-bot')->call('sendMessage');
            self::fail('A RateLimitException was expected.');
        } catch (RateLimitException $error) {
            self::assertSame(429, $error->httpStatusCode());
            self::assertSame(2, $error->retryAfter());
        }
    }

    public function test_successful_file_download_does_not_read_or_rewind_the_body(): void
    {
        $body = $this->createMock(StreamInterface::class);
        $body->expects(self::never())->method('getContents');
        $body->expects(self::never())->method('rewind');
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())->method('send')->willReturn(new HttpResponse(200, [], $body));
        $client = new Client(new Config('test-key'), $http);

        self::assertSame($body, $client->bot('test-bot')->downloadFile('documents/test.pdf'));
    }

    public function test_failed_file_download_keeps_its_http_exception(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())->method('send')->willReturn(new HttpResponse(404, [], Utils::streamFor('{"error":"File not found"}')));
        $client = new Client(new Config('test-key'), $http);

        $this->expectException(BotNotFoundException::class);
        $this->expectExceptionMessage('File not found');
        $client->bot('test-bot')->downloadFile('documents/missing.pdf');
    }
}
