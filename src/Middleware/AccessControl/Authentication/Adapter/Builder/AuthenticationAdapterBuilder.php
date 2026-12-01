<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Authentication\Adapter\Builder;

use Psr\Container\ContainerInterface;
use LesHttp\Middleware\AccessControl\Authentication\Adapter\AuthenticationAdapter;

/**
 * @psalm-mutable
 */
interface AuthenticationAdapterBuilder
{
    /**
     * @param array<mixed> $config
     *
     * @psalm-impure
     */
    public function build(ContainerInterface $container, array $config): AuthenticationAdapter;
}
