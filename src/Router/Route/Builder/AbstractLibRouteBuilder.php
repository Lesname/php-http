<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Builder;

use Override;
use RuntimeException;
use LesValidator\Validator;
use LesHttp\Router\Route\Data\RouteData;
use Psr\Http\Server\RequestHandlerInterface;
use LesHttp\Router\Route\Data\ArrayRouteData;
use LesHttp\Router\Route\Data\MergedRouteData;
use LesHttp\Middleware\Route\Handler\RouteHandler;
use LesHttp\Middleware\AccessControl\Condition\Constraint\ConditionConstraint;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\AuthorizationConstraint;

abstract class AbstractLibRouteBuilder extends AbstractBasicRouteBuilder
{
    /** @var array<AuthorizationConstraint|class-string<AuthorizationConstraint>> */
    protected readonly array $authorizations = [];

    /** @var array<ConditionConstraint|class-string<ConditionConstraint>> */
    protected readonly array $conditions = [];

    /** @var class-string<Validator>|Validator|null */
    protected readonly Validator | string | null $validator = null;

    /** @var class-string<RequestHandlerInterface|RouteHandler>|RequestHandlerInterface|RouteHandler|null */
    protected readonly RequestHandlerInterface | RouteHandler | string | null $handler = null;

    /**
     * @param array<AuthorizationConstraint|class-string<AuthorizationConstraint>> $authorizations
     */
    public function withAuthorizations(array $authorizations): self
    {
        return clone ($this, ['authorizations' => $authorizations]);
    }

    /**
     * @param AuthorizationConstraint|class-string<AuthorizationConstraint> $authorization
     */
    public function withAddedAuthorization(AuthorizationConstraint | string $authorization): self
    {
        $authorizations = $this->authorizations;
        $authorizations[] = $authorization;

        return clone ($this, ['authorizations' => $authorizations]);
    }

    /**
     * @param array<ConditionConstraint|class-string<ConditionConstraint>> $conditions
     */
    public function withConditions(array $conditions): self
    {
        return clone ($this, ['conditions' => $conditions]);
    }

    /**
     * @param ConditionConstraint|class-string<ConditionConstraint> $condition
     */
    public function withAddedCondition(ConditionConstraint|string $condition): self
    {
        $conditions = $this->conditions;
        $conditions[] = $condition;

        return clone ($this, ['conditions' => $conditions]);
    }

    /**
     * @param Validator|class-string<Validator> $validator
     */
    public function withValidator(Validator|string $validator): self
    {
        return clone ($this, ['validator' => $validator]);
    }

    /**
     * @param class-string<RequestHandlerInterface|RouteHandler>|RequestHandlerInterface|RouteHandler $handler
     */
    public function withHandler(RequestHandlerInterface|RouteHandler|string $handler): self
    {
        return clone ($this, ['handler' => $handler]);
    }

    #[Override]
    protected function buildOptions(): RouteData
    {
        if (count($this->authorizations) === 0) {
            throw new RuntimeException();
        }

        if ($this->handler === null) {
            throw new RuntimeException();
        }

        return new MergedRouteData(
            [
                new ArrayRouteData(
                    [
                        'authorizations' => $this->authorizations,
                        'conditions' => $this->conditions,
                        'validator' => $this->validator,
                        'handler' => $this->handler,
                    ],
                ),
                parent::buildOptions(),
            ],
        );
    }
}
