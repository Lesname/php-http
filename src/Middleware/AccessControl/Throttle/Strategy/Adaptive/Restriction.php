<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy\Adaptive;

final class Restriction
{
    /**
     * @param non-empty-list<HistoryWindow> $historyWindows
     * @param int<1, max> $duration
     * @param int<1, max>|float $toleranceModifier
     */
    public function __construct(
        public readonly int $minAllowedRequests,
        public readonly int $duration,
        public readonly float|int $toleranceModifier,
        public readonly array $historyWindows,
    ) {}
}
