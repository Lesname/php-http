<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authentication\Adapter;

use NoDiscard;
use Psr\Container\ContainerInterface;
use LesHttp\Middleware\AccessControl\Authentication\Adapter\Builder\AuthenticationAdapterBuilder;

/**
 * @deprecated
 */
final class AuthenticationAdapterHelper
{
    /**
     * @param array<mixed> $config
     */
    #[NoDiscard]
    public static function fromConfig(ContainerInterface $container, array $config): AuthenticationAdapter
    {
        assert(is_string($config['builder']));
        assert(is_subclass_of($config['builder'], AuthenticationAdapterBuilder::class));

        $builder = new $config['builder']();

        assert(is_array($config['config']));

        return $builder->build($container, $config['config']);
    }
}
