<?php

declare(strict_types=1);

namespace LesHttpTest\Router\Route\Data;

use LesHttp\Router\Route\Data\ArrayRouteData;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use LesHttp\Router\Route\Data\Exception\ValueNotSet;

#[CoversClass(ArrayRouteData::class)]
class ArrayRouteDataTest extends TestCase
{
    public function testGet(): void
    {
        $data = new ArrayRouteData(['foo' => 'bar']);

        self::assertEquals('bar', $data->get('foo'));
    }

    public function testGetNotSet(): void
    {
        self::expectException(ValueNotSet::class);

        $data = new ArrayRouteData(['foo' => 'bar']);
        $data->get('fiz');
    }

    public function testHas(): void
    {
        $data = new ArrayRouteData(['foo' => 'bar']);

        self::assertTrue($data->has('foo'));
        self::assertFalse($data->has('fiz'));
    }

    public function testTry(): void
    {
        $data = new ArrayRouteData(['foo' => 'bar']);

        self::assertSame('bar', $data->try('foo'));
        self::assertSame('biz', $data->try('fiz', 'biz'));
    }

    public function testToArray(): void
    {
        $data = new ArrayRouteData(['foo' => 'bar']);

        self::assertSame(['foo' => 'bar'], $data->toArray());
    }
}
