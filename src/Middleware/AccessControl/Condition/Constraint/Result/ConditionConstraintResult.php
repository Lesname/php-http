<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Condition\Constraint\Result;

use JsonSerializable;

/**
 * @psalm-immutable
 */
interface ConditionConstraintResult extends JsonSerializable
{
    /**
     * @psalm-capabilities read-props
     */
    public function isSatisfied(): bool;

    /**
     * @psalm-capabilities read-props
     */
    public function getCategory(): ResultCategory;
}
