<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy\Policy;

final class Restriction
{
    public function __construct(
        public readonly int $duration,
        public readonly int $requests,
        public readonly Target $target,
    ) {}
}
