<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Data;

/**
 * @psalm-immutable
 */
abstract class AbstractRouteData implements RouteData
{
    public function mergeWith(RouteData $other): RouteData
    {
        return new MergedRouteData([$this, $other]);
    }
}
