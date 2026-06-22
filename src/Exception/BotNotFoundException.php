<?php

declare(strict_types=1);

namespace BotGate\Exception;

/**
 * Thrown when the requested bot public id does not exist (HTTP 404).
 */
final class BotNotFoundException extends BotGateException {}
