<?php

declare(strict_types=1);

namespace BotGate\Exception;

/**
 * Thrown client-side when a blocked method (e.g. getUpdates) is called.
 *
 * The request is never sent to BotGate.
 */
final class BlockedMethodException extends BotGateException {}
