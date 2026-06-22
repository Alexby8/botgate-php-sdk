<?php

declare(strict_types=1);

namespace BotGate\Http;

/**
 * Pauses execution; abstracted so retry behaviour can be controlled and tested.
 */
interface SleeperInterface
{
    public function sleep(int $milliseconds): void;
}
