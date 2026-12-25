<?php

declare(strict_types=1);

namespace LesHttp\Middleware\Input;

use NoDiscard;
use Psr\Container\ContainerInterface;

final class IpMiddlewareFactory
{
    #[NoDiscard]
    public function __invoke(ContainerInterface $container): IpMiddleware
    {
        $config = $container->get('config');
        assert(is_array($config));

        if (isset($config[IpMiddleware::class])) {
            assert(is_array($config[IpMiddleware::class]));

            $ipField = $config[IpMiddleware::class]['ipField'] ?? IpMiddleware::DEFAULT_IP_FIELD;
            assert(is_string($ipField));
        } else {
            $ipField = IpMiddleware::DEFAULT_IP_FIELD;
        }

        return new IpMiddleware($ipField);
    }
}
