<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy;

use NoDiscard;
use Psr\Clock\ClockInterface;
use Doctrine\DBAL\Connection;
use Psr\Container\ContainerInterface;

final class AdaptiveThrottleStrategyFactory
{
    #[NoDiscard]
    public function __invoke(ContainerInterface $container): AdaptiveThrottleStrategy
    {
        $clock = $container->get(ClockInterface::class);
        assert($clock instanceof ClockInterface);

        $db = $container->get(Connection::class);
        assert($db instanceof Connection);

        $config = $container->get('config');
        assert(is_array($config));

        if (isset($config[AdaptiveThrottleStrategy::class])) {
            assert(is_array($config[AdaptiveThrottleStrategy::class]));

            $restrictions = $config[AdaptiveThrottleStrategy::class]['restrictions'] ?? [];
            assert(is_array($restrictions));
        } else {
            $restrictions = [];
        }

        // @phpstan-ignore argument.type
        return new AdaptiveThrottleStrategy($clock, $db, $restrictions);
    }
}
