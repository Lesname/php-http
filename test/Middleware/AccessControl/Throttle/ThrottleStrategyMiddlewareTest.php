<?php

declare(strict_types=1);

namespace LesHttpTest\Middleware\AccessControl\Throttle;

use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\ThrottleStrategy;
use LesHttp\Middleware\AccessControl\Throttle\ThrottleStrategyMiddleware;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ThrottleStrategyMiddleware::class)]
class ThrottleStrategyMiddlewareTest extends TestCase
{
    public function testProcessAllowed(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);

        $fStrategy = $this->createMock(ThrottleStrategy::class);
        $fStrategy
            ->expects($this->once())
            ->method('isThrottled')
            ->with($request)
            ->willReturn(false);

        $sStrategy = $this->createMock(ThrottleStrategy::class);
        $sStrategy
            ->expects($this->once())
            ->method('isThrottled')
            ->with($request)
            ->willReturn(false);

        $responseFactory = $this->createMock(ResponseFactoryInterface::class);

        $streamFactory = $this->createMock(StreamFactoryInterface::class);

        $connection = $this->createMock(Connection::class);

        $clock = $this->createMock(ClockInterface::class);

        $middleware = new ThrottleStrategyMiddleware(
            $responseFactory,
            $streamFactory,
            $connection,
            $clock,
            [
                $fStrategy,
                $sStrategy,
            ],
        );


        $response = $this->createMock(ResponseInterface::class);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler
            ->expects(self::once())
            ->method('handle')
            ->with($request)
            ->willReturn($response);

        self::assertSame($response, $middleware->process($request, $handler));
    }

    public function testProcessNotAllowed(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);

        $fStrategy = $this->createMock(ThrottleStrategy::class);
        $fStrategy
            ->expects($this->once())
            ->method('isThrottled')
            ->with($request)
            ->willReturn(false);

        $sStrategy = $this->createMock(ThrottleStrategy::class);
        $sStrategy
            ->expects($this->once())
            ->method('isThrottled')
            ->with($request)
            ->willReturn(true);

        $response = $this->createMock(ResponseInterface::class);

        $responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $responseFactory
            ->expects($this->once())
            ->method('createResponse')
            ->with(429)
            ->willReturn($response);

        $body = $this->createMock(StreamInterface::class);
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory
            ->expects($this->once())
            ->method('createStream')
            ->willReturn($body);

        $response
            ->expects(self::once())
            ->method('withAddedHeader')
            ->willReturnSelf();

        $response
            ->expects(self::once())
            ->method('withBody')
            ->with($body)
            ->willReturnSelf();

        $connection = $this->createMock(Connection::class);

        $clock = $this->createMock(ClockInterface::class);

        $middleware = new ThrottleStrategyMiddleware(
            $responseFactory,
            $streamFactory,
            $connection,
            $clock,
            [
                $fStrategy,
                $sStrategy,
            ],
        );

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler
            ->expects(self::never())
            ->method('handle');

        self::assertSame($response, $middleware->process($request, $handler));
    }
}
