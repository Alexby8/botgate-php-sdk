<?php

declare(strict_types=1);

namespace BotGate\Exception;

/**
 * Thrown when a webhook signature fails verification.
 */
final class InvalidSignatureException extends BotGateException {}
