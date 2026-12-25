<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authentication\Adapter\Builder;

use Override;
use NoDiscard;
use Psr\Container\ContainerInterface;
use LesToken\Codec\Builder\TokenCodecBuilder;
use LesHttp\Middleware\AccessControl\Authentication\Adapter\AuthenticationAdapter;
use LesHttp\Middleware\AccessControl\Authentication\Adapter\BearerAuthenticationAdapter;

final class BearerAuthenticationAdapterBuilder implements AuthenticationAdapterBuilder
{
    /**
     * @param array<mixed> $config
     */
    #[Override]
    #[NoDiscard]
    public function build(ContainerInterface $container, array $config): AuthenticationAdapter
    {
        assert(is_array($config['codec']));

        $codecSettings = $config['codec'];
        assert(is_string($codecSettings['builder']));
        assert(is_subclass_of($codecSettings['builder'], TokenCodecBuilder::class));
        assert(is_array($codecSettings['config']));

        $codec = (new $codecSettings['builder']())
            ->make($container, $codecSettings['config']);

        return new BearerAuthenticationAdapter($codec);
    }
}
