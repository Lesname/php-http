<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Condition\Constraint;

use NoDiscard;
use Psr\Http\Message\ServerRequestInterface;
use LesHttp\Middleware\AccessControl\Condition\Constraint\Result\ConditionConstraintResult;

/**
 * @psalm-mutable
 */
interface ConditionConstraint
{
    /**
     * @psalm-impure
     */
    #[NoDiscard]
    public function satisfies(ServerRequestInterface $request): ConditionConstraintResult;
}
