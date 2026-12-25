<?php

declare(strict_types=1);

namespace LesHttp\Router;

use NoDiscard;
use LesHttp\Router\Route\Route;
use Psr\Http\Message\RequestInterface;

/**
 * @psalm-mutable
 */
interface Router
{
    /**
     * @psalm-impure
     */
    #[NoDiscard]
    public function match(RequestInterface $request): ?Route;
}
