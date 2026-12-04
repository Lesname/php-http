<?php

declare(strict_types=1);

namespace LesHttp\Handler\Parameter;

use Psr\Http\Server\MiddlewareInterface;

final class HandlerSettings
{
    public const int PRIO_DISPATCH = 0;
    public const int PRIO_CONDITION = 10;
    public const int PRIO_AUTHORIZATION = 20;
    public const int PRIO_VALIDATION = 30;
    public const int PRIO_LOCALE = 40;
    public const int PRIO_INPUT_DECODE = 50;
    public const int PRIO_THROTTLE = 60;
    public const int PRIO_NO_ROUTE = 70;
    public const int PRIO_ROUTER = 80;
    public const int PRIO_AUTHENTICATION = 90;
    public const int PRIO_ANALYTICS = 100;
    public const int PRIO_INPUT_PREPARE = 110;
    public const int PRIO_CATCH = 120;
    public const int PRIO_CORS = 130;

    /**
     * @param class-string<MiddlewareInterface> $handler
     */
    public function __construct(
        public readonly int $priority,
        public readonly string $handler,
    ) {}
}
