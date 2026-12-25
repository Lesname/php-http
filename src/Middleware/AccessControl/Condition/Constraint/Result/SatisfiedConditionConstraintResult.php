<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Condition\Constraint\Result;

use Override;
use NoDiscard;

/**
 * @psalm-immutable
 */
final class SatisfiedConditionConstraintResult implements ConditionConstraintResult
{
    /**
     * @psalm-pure
     */
    #[Override]
    #[NoDiscard]
    public function isSatisfied(): bool
    {
        return true;
    }

    /**
     * @psalm-capabilities read-props
     */
    #[Override]
    #[NoDiscard]
    public function getCategory(): ResultCategory
    {
        return ResultCategory::Ok;
    }

    /**
     * @psalm-pure
     */
    #[Override]
    #[NoDiscard]
    public function jsonSerialize(): mixed
    {
        return null;
    }
}
