<?php

declare(strict_types=1);

namespace BotGate\Exception;

/**
 * Thrown when the bot is disabled or the method is forbidden (HTTP 403).
 */
final class ForbiddenException extends BotGateException {}
