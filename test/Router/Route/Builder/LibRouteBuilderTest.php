<?php

declare(strict_types=1);

namespace LesHttpTest\Router\Route\Builder;

use LesHttp\Router\Route\Builder\LibRouteBuilder;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use LesHttp\Middleware\Route\Handler\RouteHandler;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\AuthorizationConstraint;

#[CoversClass(LibRouteBuilder::class)]
class LibRouteBuilderTest extends TestCase
{
    public function testBuild(): void
    {
        $builder = new LibRouteBuilder();
        $builder = $builder
            ->withMethod('GET')
            ->withPath('/')
            ->withAddedOption('foo', 'bar')
            ->withAuthorizations([AuthorizationConstraint::class])
            ->withAddedAuthorization(AuthorizationConstraint::class)
            ->withHandler(RouteHandler::class);

        $route = $builder->build();

        self::assertSame('GET', $route->getMethod());
        self::assertSame('/', $route->getPath());
        self::assertSame(
            [
                'authorizations' => [
                    AuthorizationConstraint::class,
                    AuthorizationConstraint::class,
                ],
                'conditions' => [],
                'validator' => null,
                'handler' => RouteHandler::class,
                'foo' => 'bar',
            ],
            $route->getOptions()->toArray(),
        );
    }
}
