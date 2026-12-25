<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Condition\Constraint\Result;

use NoDiscard;
use JsonSerializable;

/**
 * @psalm-immutable
 */
interface ConditionConstraintResult extends JsonSerializable
{
    /**
     * @psalm-capabilities read-props
     */
    #[NoDiscard]
    public function isSatisfied(): bool;

    /**
     * @psalm-capabilities read-props
     */
    #[NoDiscard]
    public function getCategory(): ResultCategory;
}
