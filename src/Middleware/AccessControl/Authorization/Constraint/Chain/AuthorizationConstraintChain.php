<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authorization\Constraint\Chain;

use Override;
use NoDiscard;
use Psr\Http\Message\ServerRequestInterface;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\AuthorizationConstraint;

final class AuthorizationConstraintChain implements AuthorizationConstraint
{
    /**
     * @param non-empty-list<AuthorizationConstraint> $constraints
     */
    public function __construct(
        public readonly ChainOperator $operator,
        public readonly array $constraints,
    ) {}

    /**
     * @param non-empty-list<AuthorizationConstraint> $constraints
     */
    #[NoDiscard]
    public static function and(array $constraints): self
    {
        return new self(ChainOperator::And, $constraints);
    }

    /**
     * @param non-empty-list<AuthorizationConstraint> $constraints
     */
    #[NoDiscard]
    public static function or(array $constraints): self
    {
        return new self(ChainOperator::Or, $constraints);
    }

    #[Override]
    #[NoDiscard]
    public function isAllowed(ServerRequestInterface $request): bool
    {
        $callback = static fn (AuthorizationConstraint $constraint): bool => $constraint->isAllowed($request);

        return match ($this->operator) {
            ChainOperator::And => array_all($this->constraints, $callback),
            ChainOperator::Or => array_any($this->constraints, $callback),
        };
    }

    /**
     * @param array{operator: ChainOperator, constraints: non-empty-list<AuthorizationConstraint>} $an_array
     */
    public static function __set_state(array $an_array): object
    {
        return new self($an_array['operator'], $an_array['constraints']);
    }
}
