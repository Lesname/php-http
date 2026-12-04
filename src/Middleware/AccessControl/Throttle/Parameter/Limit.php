<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Parameter;

/**
 * @psalm-immutable
 *
 * @deprecated
 */
final class Limit
{
    public function __construct(
        public readonly int $duration,
        public readonly int $points,
        public readonly ?string $action = null,
        public readonly ?By $by = null,
    ) {}
}
