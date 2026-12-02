<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Parameter;

/**
 * @psalm-immutable
 */
final class Limit
{
    public function __construct(
        public readonly int $duration,
        public readonly int $points,
        /** @deprecated put them on a route it self */
        public readonly ?string $action = null,
        public readonly ?By $by = null,
    ) {}
}
