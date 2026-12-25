<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authorization\Constraint;

use Override;
use NoDiscard;
use Psr\Http\Message\ServerRequestInterface;
use LesValueObject\Composite\ForeignReference;

/**
 * @psalm-mutable
 */
final class SelfAuthorizationConstraint implements AuthorizationConstraint
{
    /**
     * @psalm-impure
     */
    #[Override]
    #[NoDiscard]
    public function isAllowed(ServerRequestInterface $request): bool
    {
        $identityReference = $request->getAttribute('identity.reference');

        if (!$identityReference instanceof ForeignReference) {
            return false;
        }

        $body = $request->getParsedBody();

        if (!is_array($body) || !isset($body['id']) || !is_string($body['id'])) {
            return false;
        }

        return $identityReference->id->isEqual($body['id']);
    }
}
