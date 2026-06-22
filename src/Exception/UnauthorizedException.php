<?php

declare(strict_types=1);

namespace BotGate\Exception;

/**
 * Thrown when the API key is missing or invalid (HTTP 401).
 */
final class UnauthorizedException extends BotGateException {}
