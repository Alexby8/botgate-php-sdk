<?php

declare(strict_types=1);

namespace BotGate\Http;

/**
 * Default sleeper backed by the native usleep() function.
 */
final class UsleepSleeper implements SleeperInterface
{
    public function sleep(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }
}
