<?php

declare(strict_types=1);

namespace BotGate\Http;

use BotGate\Exception\TransportException;

/**
 * Abstraction over the HTTP transport used by the SDK.
 *
 * Implementations must not throw on non-2xx responses; only genuine transport
 * failures should raise a {@see TransportException}.
 */
interface HttpClientInterface
{
    /**
     * @throws TransportException on a network-level failure.
     */
    public function send(HttpRequest $request): HttpResponse;
}
