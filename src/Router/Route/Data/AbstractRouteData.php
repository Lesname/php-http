<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Data;

use Override;
use NoDiscard;

/**
 * @psalm-immutable
 */
abstract class AbstractRouteData implements RouteData
{
    #[Override]
    #[NoDiscard]
    public function mergeWith(RouteData $other): RouteData
    {
        return new MergedRouteData([$this, $other]);
    }
}
