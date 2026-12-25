<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy;

use NoDiscard;
use Psr\Http\Message\ServerRequestInterface;

interface ThrottleStrategy
{
    #[NoDiscard]
    public function isThrottled(ServerRequestInterface $request): bool;
}
