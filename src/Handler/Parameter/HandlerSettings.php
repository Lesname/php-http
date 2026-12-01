<?php

declare(strict_types=1);

namespace LesHttp\Handler\Parameter;

use Psr\Http\Server\MiddlewareInterface;

final class HandlerSettings
{
    /**
     * @param class-string<MiddlewareInterface> $handler
     */
    public function __construct(
        public readonly int $priority,
        public readonly string $handler,
    ) {}
}
