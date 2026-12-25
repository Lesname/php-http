<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authentication;

use NoDiscard;
use Psr\Container\ContainerInterface;
use LesHttp\Middleware\AccessControl\Authentication\Adapter\AuthenticationAdapter;
use LesHttp\Middleware\AccessControl\Authentication\Adapter\Builder\AuthenticationAdapterBuilder;

final class AuthenticationMiddlewareFactory
{
    #[NoDiscard]
    public function __invoke(ContainerInterface $container): AuthenticationMiddleware
    {
        $config = $container->get('config');

        assert(is_array($config));
        assert(is_array($config[AuthenticationMiddleware::class]));
        assert(is_array($config[AuthenticationMiddleware::class]['adapters']));

        $adapters = [];

        foreach ($config[AuthenticationMiddleware::class]['adapters'] as $adapter) {
            assert(is_array($adapter));

            $adapters[] = $this->makeAdapter($container, $adapter);
        }

        return new AuthenticationMiddleware($adapters);
    }

    /**
     * @param array<mixed> $config
     */
    #[NoDiscard]
    private function makeAdapter(ContainerInterface $container, array $config): AuthenticationAdapter
    {
        assert(is_string($config['builder']));
        assert(is_subclass_of($config['builder'], AuthenticationAdapterBuilder::class));

        $builder = new $config['builder']();

        assert(is_array($config['config']));

        return $builder->build($container, $config['config']);
    }
}
