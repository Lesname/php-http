<?php

declare(strict_types=1);

namespace LesHttpTest\Middleware\AccessControl\Throttle\Strategy;

use Time\Duration;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Doctrine\DBAL\Connection;
use LesHttp\Router\Route\Route;
use Doctrine\DBAL\Query\QueryBuilder;
use LesHttp\Router\Route\Data\RouteData;
use Psr\Http\Message\ServerRequestInterface;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\Adaptive\Restriction;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\Adaptive\HistoryWindow;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\AdaptiveThrottleStrategy;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(AdaptiveThrottleStrategy::class)]
class AdaptiveThrottleStrategyTest extends TestCase
{
    public function testAllowedMinAllowed(): void
    {
        $route = $this->createMock(Route::class);

        $request = $this->createMock(ServerRequestInterface::class);
        $request
            ->method('getAttribute')
            ->willReturnMap(
                [
                    ['route', null, $route],
                ]
            );

        $clock = $this->createMock(ClockInterface::class);
        $date = (new DateTimeImmutable())->setTimestamp(600);
        $clock->expects(self::once())->method('now')->willReturn($date);

        $activeUsageBuilder = $this->createMock(QueryBuilder::class);
        $activeUsageBuilder->expects(self::once())->method('select')->with('count(*)')->willReturnSelf();
        $activeUsageBuilder->expects(self::once())->method('from')->with('throttle_request')->willReturnSelf();
        $activeUsageBuilder
            ->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();

        $activeUsageBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(90);

        $historyUsageBuilder = $this->createMock(QueryBuilder::class);
        $historyUsageBuilder->expects(self::once())->method('select')->with('count(*)')->willReturnSelf();
        $historyUsageBuilder->expects(self::once())->method('from')->with('throttle_request')->willReturnSelf();
        $historyUsageBuilder
            ->expects(self::exactly(3))
            ->method('andWhere')
            ->willReturnSelf();
        $historyUsageBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(10);

        $db = $this->createMock(Connection::class);
        $db
            ->expects(self::exactly(2))
            ->method('createQueryBuilder')
            ->willReturnOnConsecutiveCalls($activeUsageBuilder, $historyUsageBuilder);

        $strategy = new AdaptiveThrottleStrategy(
            $clock,
            $db,
            [
                new Restriction(
                    100,
                    Duration::fromSeconds(60),
                    5,
                    [
                        new HistoryWindow(
                            Duration::fromSeconds(120),
                            Duration::fromSeconds(60),
                        ),
                        new HistoryWindow(
                            Duration::fromSeconds(360),
                            Duration::fromSeconds(60),
                        ),
                    ],
                ),
            ],
        );

        self::assertFalse($strategy->isThrottled($request));
    }

    public function testAllowedHistory(): void
    {
        $route = $this->createMock(Route::class);

        $request = $this->createMock(ServerRequestInterface::class);
        $request
            ->method('getAttribute')
            ->willReturnMap(
                [
                    ['route', null, $route],
                ]
            );

        $clock = $this->createMock(ClockInterface::class);
        $date = (new DateTimeImmutable())->setTimestamp(600);
        $clock->expects(self::once())->method('now')->willReturn($date);

        $activeUsageBuilder = $this->createMock(QueryBuilder::class);
        $activeUsageBuilder->expects(self::once())->method('select')->with('count(*)')->willReturnSelf();
        $activeUsageBuilder->expects(self::once())->method('from')->with('throttle_request')->willReturnSelf();
        $activeUsageBuilder
            ->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();

        $activeUsageBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(900);

        $historyUsageBuilder = $this->createMock(QueryBuilder::class);
        $historyUsageBuilder->expects(self::once())->method('select')->with('count(*)')->willReturnSelf();
        $historyUsageBuilder->expects(self::once())->method('from')->with('throttle_request')->willReturnSelf();
        $historyUsageBuilder
            ->expects(self::exactly(3))
            ->method('andWhere')
            ->willReturnSelf();
        $historyUsageBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(950);

        $db = $this->createMock(Connection::class);
        $db
            ->expects(self::exactly(2))
            ->method('createQueryBuilder')
            ->willReturnOnConsecutiveCalls($activeUsageBuilder, $historyUsageBuilder);

        $strategy = new AdaptiveThrottleStrategy(
            $clock,
            $db,
            [
                new Restriction(
                    100,
                    Duration::fromSeconds(60),
                    5,
                    [
                        new HistoryWindow(
                            Duration::fromSeconds(120),
                            Duration::fromSeconds(60),
                        ),
                        new HistoryWindow(
                            Duration::fromSeconds(360),
                            Duration::fromSeconds(60),
                        ),
                    ],
                ),
            ],
        );

        self::assertFalse($strategy->isThrottled($request));
    }

    public function testAllowedRoute(): void
    {
        $options = $this->createMock(RouteData::class);
        $options
            ->expects(self::once())
            ->method('has')
            ->with(AdaptiveThrottleStrategy::ROUTE_THROTTLE_ADAPTIVE_RESTRICTIONS)
            ->willReturn(true);
        $options
            ->expects(self::once())
            ->method('get')
            ->with(AdaptiveThrottleStrategy::ROUTE_THROTTLE_ADAPTIVE_RESTRICTIONS)
            ->willReturn(
                [
                    new Restriction(
                        100,
                        Duration::fromSeconds(60),
                        5,
                        [
                            new HistoryWindow(
                                Duration::fromSeconds(120),
                                Duration::fromSeconds(60),
                            ),
                            new HistoryWindow(
                                Duration::fromSeconds(360),
                                Duration::fromSeconds(60),
                            ),
                        ],
                    ),
                ],
            );

        $route = $this->createMock(Route::class);
        $route->method('getOptions')->willReturn($options);

        $request = $this->createMock(ServerRequestInterface::class);
        $request
            ->method('getAttribute')
            ->willReturnMap(
                [
                    ['route', null, $route],
                ]
            );

        $clock = $this->createMock(ClockInterface::class);
        $date = (new DateTimeImmutable())->setTimestamp(600);
        $clock->expects(self::once())->method('now')->willReturn($date);

        $activeUsageBuilder = $this->createMock(QueryBuilder::class);
        $activeUsageBuilder->expects(self::once())->method('select')->with('count(*)')->willReturnSelf();
        $activeUsageBuilder->expects(self::once())->method('from')->with('throttle_request')->willReturnSelf();
        $activeUsageBuilder
            ->expects(self::exactly(2))
            ->method('andWhere')
            ->willReturnSelf();

        $activeUsageBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(900);

        $historyUsageBuilder = $this->createMock(QueryBuilder::class);
        $historyUsageBuilder->expects(self::once())->method('select')->with('count(*)')->willReturnSelf();
        $historyUsageBuilder->expects(self::once())->method('from')->with('throttle_request')->willReturnSelf();
        $historyUsageBuilder
            ->expects(self::exactly(4))
            ->method('andWhere')
            ->willReturnSelf();
        $historyUsageBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(950);

        $db = $this->createMock(Connection::class);
        $db
            ->expects(self::exactly(2))
            ->method('createQueryBuilder')
            ->willReturnOnConsecutiveCalls($activeUsageBuilder, $historyUsageBuilder);

        $strategy = new AdaptiveThrottleStrategy(
            $clock,
            $db,
            [],
        );

        self::assertFalse($strategy->isThrottled($request));
    }
}
