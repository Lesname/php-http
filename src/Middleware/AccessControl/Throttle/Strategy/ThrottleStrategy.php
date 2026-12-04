<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy;

use Psr\Http\Message\ServerRequestInterface;

interface ThrottleStrategy
{
    public function isThrottled(ServerRequestInterface $request): bool;
}
