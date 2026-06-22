<?php

declare(strict_types=1);

namespace BotGate\Exception;

/**
 * Thrown when the underlying HTTP transport fails (network error, DNS, timeout).
 *
 * Wraps the PSR-18 client exception as the previous throwable.
 */
final class TransportException extends BotGateException {}
