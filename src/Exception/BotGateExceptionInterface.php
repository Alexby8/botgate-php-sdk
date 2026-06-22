<?php

declare(strict_types=1);

namespace BotGate\Exception;

use Throwable;

/**
 * Marker interface implemented by every exception thrown by the SDK.
 *
 * Allows consumers to catch all BotGate-related errors with a single catch block.
 */
interface BotGateExceptionInterface extends Throwable {}
