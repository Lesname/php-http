<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authorization\Constraint;

use Override;
use NoDiscard;
use Psr\Http\Message\ServerRequestInterface;
use LesValueObject\Composite\ForeignReference;

abstract class AbstractIdentityAuthorizationConstraint implements AuthorizationConstraint
{
    #[Override]
    #[NoDiscard]
    public function isAllowed(ServerRequestInterface $request): bool
    {
        $identity = $request->getAttribute('identity.reference');

        return $identity instanceof ForeignReference
            && $this->isIdentityAllowed($request, $identity);
    }

    /**
     * @psalm-impure
     */
    #[NoDiscard]
    abstract protected function isIdentityAllowed(ServerRequestInterface $request, ForeignReference $identity): bool;
}
