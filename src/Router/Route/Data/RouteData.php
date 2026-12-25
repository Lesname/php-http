<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Data;

use NoDiscard;
use LesHttp\Router\Route\Data\Exception\ValueNotSet;

/**
 * @psalm-immutable
 */
interface RouteData
{
    /**
     * @throws ValueNotSet
     */
    #[NoDiscard]
    public function get(string $id): mixed;

    #[NoDiscard]
    public function has(string $id): bool;

    #[NoDiscard]
    public function try(string $id, mixed $default = null): mixed;

    #[NoDiscard]
    public function mergeWith(RouteData $other): RouteData;

    /**
     * @return array<mixed>
     */
    #[NoDiscard]
    public function toArray(): array;
}
