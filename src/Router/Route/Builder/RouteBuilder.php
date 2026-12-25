<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Builder;

use NoDiscard;
use LesHttp\Router\Route\Route;
use LesHttp\Router\Route\Builder\Exception\CannotBuild;

interface RouteBuilder
{
    /**
     * @throws CannotBuild
     */
    #[NoDiscard]
    public function build(): Route;
}
