<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle;

use Psr\Clock\ClockInterface;
use Doctrine\DBAL\Connection;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;

final class ThrottleStrategyMiddlewareFactory
{
    public function __invoke(ContainerInterface $container): ThrottleStrategyMiddleware
    {
        $responseFactory = $container->get(ResponseFactoryInterface::class);
        assert($responseFactory instanceof ResponseFactoryInterface);

        $streamFactory = $container->get(StreamFactoryInterface::class);
        assert($streamFactory instanceof StreamFactoryInterface);

        $clock = $container->get(ClockInterface::class);
        assert($clock instanceof ClockInterface);

        $db = $container->get(Connection::class);
        assert($db instanceof Connection);

        $config = $container->get('config');
        assert(is_array($config));

        if (isset($config[ThrottleStrategyMiddleware::class])) {
            assert(is_array($config[ThrottleStrategyMiddleware::class]));

            $strategies = $config[ThrottleStrategyMiddleware::class]['strategies'] ?? [];
            assert(is_array($strategies));
        } else {
            $strategies = [];
        }

        return new ThrottleStrategyMiddleware(
            $responseFactory,
            $streamFactory,
            $clock,
            $db,
            // @phpstan-ignore argument.type
            $strategies,
        );
    }
}
