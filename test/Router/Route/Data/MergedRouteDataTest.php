<?php

declare(strict_types=1);

namespace LesHttpTest\Router\Route\Data;

use LesHttp\Router\Route\Data\RouteData;
use LesHttp\Router\Route\Data\MergedRouteData;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(MergedRouteData::class)]
class MergedRouteDataTest extends TestCase
{
    public function testGet(): void
    {
        $first = $this->createMock(RouteData::class);
        $first
            ->expects(self::exactly(2))
            ->method('has')
            ->willReturnMap(
                [
                    ['fiz', true],
                    ['biz', false],
                ]
            );
        $first
            ->expects(self::once())
            ->method('get')
            ->with('fiz')
            ->willReturn('a');

        $second = $this->createMock(RouteData::class);
        $second
            ->expects(self::once())
            ->method('has')
            ->with('biz')
            ->willReturn(true);
        $second
            ->expects(self::once())
            ->method('get')
            ->with('biz')
            ->willReturn('b');

        $merged = new MergedRouteData([$first, $second]);

        self::assertSame('a', $merged->get('fiz'));
        self::assertSame('b', $merged->get('biz'));
    }

    public function testMerge(): void
    {
        $first = $this->createMock(RouteData::class);
        $first
            ->expects(self::once())
            ->method('toArray')
            ->willReturn(
                [
                    'foo' => 'bar',
                    'fiz' => 'biz',
                ]
            );

        $second = $this->createMock(RouteData::class);
        $second
            ->expects(self::once())
            ->method('toArray')
            ->willReturn(
                [
                    'fiz' => 'bar',
                    'biz' => 'bar',
                ],
            );

        $merged = new MergedRouteData([$first, $second]);

        self::assertSame(
            [
                'foo' => 'bar',
                'fiz' => 'biz',
                'biz' => 'bar',
            ],
            $merged->toArray(),
        );
    }
}
