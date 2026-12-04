<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy\Adaptive;

use Time\Duration;

final class Restriction
{
    /**
     * @param non-empty-list<HistoryWindow> $historyWindows
     */
    public function __construct(
        public readonly int $minAllowedRequests,
        public readonly Duration $duration,
        public readonly float|int $toleranceModifier,
        public readonly array $historyWindows,
    ) {}
}
