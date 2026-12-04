<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Builder;

use LesHttp\Router\Route\Route;
use LesHttp\Router\Route\Builder\Exception\CannotBuild;

interface RouteBuilder
{
    /**
     * @throws CannotBuild
     */
    public function build(): Route;
}
