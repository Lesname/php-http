<?php

declare(strict_types=1);

namespace LesHttp\Middleware\Route\Handler;

use NoDiscard;
use LesHttp\Router\Route\Route;
use Psr\Http\Message\ServerRequestInterface;
use LesHttp\Middleware\Route\Handler\Response\HandleResponse;

/**
 * @psalm-mutable
 */
interface RouteHandler
{
    /**
     * @psalm-impure
     */
    #[NoDiscard]
    public function handle(ServerRequestInterface $request, Route $route): HandleResponse;
}
