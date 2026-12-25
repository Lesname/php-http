<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle;

use NoDiscard;
use RuntimeException;
use Psr\Clock\ClockInterface;
use Doctrine\DBAL\Connection;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\ThrottleStrategy;

final class ThrottleStrategyMiddlewareFactory
{
    #[NoDiscard]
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

        $strategies = [];

        if (isset($config[ThrottleStrategyMiddleware::class])) {
            assert(is_array($config[ThrottleStrategyMiddleware::class]));

            if (isset($config[ThrottleStrategyMiddleware::class]['strategies']) && is_array($config[ThrottleStrategyMiddleware::class]['strategies'])) {
                foreach ($config[ThrottleStrategyMiddleware::class]['strategies'] as $strategy) {
                    if (is_string($strategy)) {
                        $strategy = $container->get($strategy);
                    }

                    if (!$strategy instanceof ThrottleStrategy) {
                        throw new RuntimeException('Throttle strategy expected got ' . get_debug_type($strategy));
                    }

                    $strategies[] = $strategy;
                }
            }
        }

        return new ThrottleStrategyMiddleware(
            $responseFactory,
            $streamFactory,
            $clock,
            $db,
            $strategies,
        );
    }
}
