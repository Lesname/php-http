<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy\Adaptive;

final class HistoryWindow
{
    /**
     * @param int<1, max> $lookback
     * @param int<1, max> $duration
     */
    public function __construct(
        public readonly int $lookback,
        public readonly int $duration,
    ) {}
}
