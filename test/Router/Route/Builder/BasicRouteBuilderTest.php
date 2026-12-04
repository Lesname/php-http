<?php

declare(strict_types=1);

namespace LesHttpTest\Router\Route\Builder;

use LesHttp\Router\Route\Builder\BasicRouteBuilder;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use LesHttp\Router\Route\Builder\Exception\PathMissing;
use LesHttp\Router\Route\Builder\Exception\MethodMissing;

#[CoversClass(BasicRouteBuilder::class)]
class BasicRouteBuilderTest extends TestCase
{
    public function testBuild(): void
    {
        $builder = new BasicRouteBuilder();
        $builder = $builder
            ->withMethod('GET')
            ->withPath('/')
            ->withAddedOption('foo', 'bar');

        $route = $builder->build();

        self::assertSame('GET', $route->getMethod());
        self::assertSame('/', $route->getPath());
        self::assertSame(['foo' => 'bar'], $route->getOptions()->toArray());
    }

    public function testBuildNoMethod(): void
    {
        self::expectException(MethodMissing::class);

        $builder = new BasicRouteBuilder();
        $builder = $builder
            ->withPath('/')
            ->withAddedOption('foo', 'bar');

        $builder->build();
    }

    public function testBuidNoPath(): void
    {
        self::expectException(PathMissing::class);

        $builder = new BasicRouteBuilder();
        $builder = $builder
            ->withMethod('GET')
            ->withAddedOption('foo', 'bar');

        $builder->build();
    }
}
