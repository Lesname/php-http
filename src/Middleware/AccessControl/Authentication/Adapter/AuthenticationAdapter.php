<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authentication\Adapter;

use NoDiscard;
use Psr\Http\Message\ServerRequestInterface;

/**
 * @psalm-mutable
 */
interface AuthenticationAdapter
{
    /**
     * @psalm-impure
     */
    #[NoDiscard]
    public function resolve(ServerRequestInterface $request): ?Identity;
}
