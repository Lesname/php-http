<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Condition\Constraint\Result;

use Override;
use NoDiscard;

/**
 * @psalm-immutable
 */
final class UnsatisfiedConditionConstraintResult implements ConditionConstraintResult
{
    public readonly ResultCategory $errorType;

    /**
     * @param array<string, string | int | float> $context
     *
     * @internal
     *
     * @psalm-pure
     */
    public function __construct(
        public readonly string $code,
        public readonly array $context = [],
        ?ResultCategory $errorType = null,
    ) {
        $this->errorType = $errorType ?? ResultCategory::Conflict;
    }

    /**
     * @param array<string, string | int | float> $context
     *
     * @psalm-pure
     */
    #[NoDiscard]
    public static function conflict(string $code, array $context = []): UnsatisfiedConditionConstraintResult
    {
        return new self($code, $context, ResultCategory::Conflict);
    }

    /**
     * @param array<string, string | int | float> $context
     *
     * @psalm-pure
     */
    #[NoDiscard]
    public static function constraint(string $code, array $context = []): UnsatisfiedConditionConstraintResult
    {
        return new self($code, $context, ResultCategory::Constraint);
    }

    /**
     * @psalm-pure
     */
    #[Override]
    #[NoDiscard]
    public function isSatisfied(): bool
    {
        return false;
    }

    /**
     * @psalm-capabilities read-props
     */
    #[Override]
    #[NoDiscard]
    public function getCategory(): ResultCategory
    {
        return $this->errorType;
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    #[NoDiscard]
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code,
            'context' => $this->context,
        ];
    }
}
