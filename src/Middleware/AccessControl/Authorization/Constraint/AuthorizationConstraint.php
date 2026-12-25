<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authorization\Constraint;

use NoDiscard;
use Psr\Http\Message\ServerRequestInterface;

interface AuthorizationConstraint
{
    #[NoDiscard]
    public function isAllowed(ServerRequestInterface $request): bool;
}
