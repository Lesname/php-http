<?php

declare(strict_types=1);

namespace LesHttpTest\Middleware\AccessControl\Throttle\Strategy;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Doctrine\DBAL\Connection;
use Psr\Http\Message\UriInterface;
use LesHttp\Router\Route\ArrayRoute;
use Doctrine\DBAL\Query\QueryBuilder;
use Psr\Http\Message\ServerRequestInterface;
use LesHttp\Router\Route\Data\ArrayRouteData;
use LesValueObject\Composite\ForeignReference;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\Policy\Target;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\Policy\Restriction;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\PolicyThrottleStrategy;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PolicyThrottleStrategy::class)]
class PolicyThrottleStrategyTest extends TestCase
{
    public function testAllowed(): void
    {
        $identityBuilder = $this->createMock(QueryBuilder::class);
        $identityBuilder
            ->expects(self::once())
            ->method('select')
            ->with('count(*)')
            ->willReturnSelf();
        $identityBuilder
            ->expects(self::once())
            ->method('from')
            ->with('throttle_request')
            ->willReturnSelf();

        $identityBuilder
            ->expects(self::exactly(2))
            ->method('andWhere')
            ->withParameterSetsInOrder(
                ['requested_on >= :since'],
                ['identity = :identity'],
            )
            ->willReturnSelf();
        $identityBuilder
            ->expects(self::exactly(2))
            ->method('setParameter')
            ->withParameterSetsInOrder(
                ['since', 360_000],
                ['identity', 'foo/123'],
            )
            ->willReturnSelf();
        $identityBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(120);

        $ipBuilder = $this->createMock(QueryBuilder::class);
        $ipBuilder
            ->expects(self::once())
            ->method('select')
            ->with('count(*)')
            ->willReturnSelf();
        $ipBuilder
            ->expects(self::once())
            ->method('from')
            ->with('throttle_request')
            ->willReturnSelf();

        $ipBuilder
            ->expects(self::exactly(3))
            ->method('andWhere')
            ->withParameterSetsInOrder(
                ['requested_on >= :since'],
                ['path = :path'],
                ['ip = :ip'],
            )
            ->willReturnSelf();
        $ipBuilder
            ->expects(self::exactly(3))
            ->method('setParameter')
            ->withParameterSetsInOrder(
                ['since', 540_000],
                ['path', '/foo'],
                ['ip', '::1'],
            )
            ->willReturnSelf();
        $ipBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(30);

        $db = $this->createMock(Connection::class);
        $db
            ->expects(self::exactly(2))
            ->method('createQueryBuilder')
            ->willReturnOnConsecutiveCalls(
                $ipBuilder,
                $identityBuilder,
            );

        $clock = $this->createMock(ClockInterface::class);
        $date = (new DateTimeImmutable())->setTimestamp(600);
        $clock->expects(self::exactly(2))->method('now')->willReturn($date);

        $strategy = new PolicyThrottleStrategy(
            $clock,
            $db,
            [
                new Restriction(
                    240,
                    120,
                    Target::Identity,
                ),
            ],
        );

        $uri = $this->createMock(UriInterface::class);
        $uri->expects(self::once())->method('getPath')->willReturn('/foo');

        $request = $this->createMock(ServerRequestInterface::class);
        $request->expects(self::once())->method('getUri')->willReturn($uri);
        $request
            ->method('getAttribute')
            ->willReturnMap(
                [
                    ['ip', null, '::1'],
                    ['identity.reference', null, ForeignReference::fromString('foo/123')],
                    [
                        'route',
                        null,
                        new ArrayRoute(
                            'get',
                            '/foo',
                            new ArrayRouteData(
                                [
                                    PolicyThrottleStrategy::ROUTE_THROTTLE_POLICY_RESTRICTIONS => [
                                        new Restriction(
                                            60,
                                            30,
                                            Target::Ip,
                                        ),
                                    ],
                                ],
                            ),
                        ),
                    ],
                ],
            );

        self::assertFalse($strategy->isThrottled($request));
    }

    public function testNotAllowedGlobalRestrictions(): void
    {
        $identityBuilder = $this->createMock(QueryBuilder::class);
        $identityBuilder
            ->expects(self::once())
            ->method('select')
            ->with('count(*)')
            ->willReturnSelf();
        $identityBuilder
            ->expects(self::once())
            ->method('from')
            ->with('throttle_request')
            ->willReturnSelf();

        $identityBuilder
            ->expects(self::exactly(2))
            ->method('andWhere')
            ->withParameterSetsInOrder(
                ['requested_on >= :since'],
                ['identity = :identity'],
            )
            ->willReturnSelf();
        $identityBuilder
            ->expects(self::exactly(2))
            ->method('setParameter')
            ->withParameterSetsInOrder(
                ['since', 360_000],
                ['identity', 'foo/123'],
            )
            ->willReturnSelf();
        $identityBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn('121');

        $db = $this->createMock(Connection::class);
        $db
            ->expects(self::once())
            ->method('createQueryBuilder')
            ->willReturn($identityBuilder);

        $clock = $this->createMock(ClockInterface::class);
        $date = (new DateTimeImmutable())->setTimestamp(600);
        $clock->expects(self::once())->method('now')->willReturn($date);

        $strategy = new PolicyThrottleStrategy(
            $clock,
            $db,
            [
                new Restriction(
                    240,
                    120,
                    Target::Identity,
                ),
            ],
        );

        $request = $this->createMock(ServerRequestInterface::class);
        $request->expects(self::never())->method('getUri');
        $request
            ->method('getAttribute')
            ->willReturnMap(
                [
                    ['ip', null, '::1'],
                    ['identity.reference', null, ForeignReference::fromString('foo/123')],
                    [
                        'route',
                        null,
                        new ArrayRoute(
                            'get',
                            '/foo',
                            new ArrayRouteData([PolicyThrottleStrategy::ROUTE_THROTTLE_POLICY_RESTRICTIONS => []]),
                        ),
                    ],
                ],
            );

        self::assertTrue($strategy->isThrottled($request));
    }

    public function testNotAllowedRouteRestrictions(): void
    {
        $ipBuilder = $this->createMock(QueryBuilder::class);
        $ipBuilder
            ->expects(self::once())
            ->method('select')
            ->with('count(*)')
            ->willReturnSelf();
        $ipBuilder
            ->expects(self::once())
            ->method('from')
            ->with('throttle_request')
            ->willReturnSelf();

        $ipBuilder
            ->expects(self::exactly(3))
            ->method('andWhere')
            ->withParameterSetsInOrder(
                ['requested_on >= :since'],
                ['path = :path'],
                ['ip = :ip'],
            )
            ->willReturnSelf();
        $ipBuilder
            ->expects(self::exactly(3))
            ->method('setParameter')
            ->withParameterSetsInOrder(
                ['since', 540_000],
                ['path', '/foo'],
                ['ip', '::1'],
            )
            ->willReturnSelf();
        $ipBuilder
            ->expects(self::once())
            ->method('fetchOne')
            ->willReturn(31);

        $db = $this->createMock(Connection::class);
        $db
            ->expects(self::once())
            ->method('createQueryBuilder')
            ->willReturn($ipBuilder);

        $clock = $this->createMock(ClockInterface::class);
        $date = (new DateTimeImmutable())->setTimestamp(600);
        $clock->expects(self::once())->method('now')->willReturn($date);

        $strategy = new PolicyThrottleStrategy($clock, $db, []);

        $uri = $this->createMock(UriInterface::class);
        $uri->expects(self::once())->method('getPath')->willReturn('/foo');

        $request = $this->createMock(ServerRequestInterface::class);
        $request->expects(self::once())->method('getUri')->willReturn($uri);
        $request
            ->method('getAttribute')
            ->willReturnMap(
                [
                    ['ip', null, '::1'],
                    ['identity.reference', null, ForeignReference::fromString('foo/123')],
                    [
                        'route',
                        null,
                        new ArrayRoute(
                            'get',
                            '/foo',
                            new ArrayRouteData(
                                [
                                    PolicyThrottleStrategy::ROUTE_THROTTLE_POLICY_RESTRICTIONS => [
                                        new Restriction(
                                            60,
                                            30,
                                            Target::Ip,
                                        ),
                                    ],
                                ],
                            ),
                        ),
                    ],
                ],
            );

        self::assertTrue($strategy->isThrottled($request));
    }
}
