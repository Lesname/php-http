<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy\Adaptive;

use Time\Duration;

final class HistoryWindow
{
    public function __construct(
        public readonly Duration $lookback,
        public readonly Duration $duration,
    ) {}
}
