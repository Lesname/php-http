<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Data;

use LesHttp\Router\Route\Data\Exception\ValueNotSet;

/**
 * @psalm-immutable
 */
interface RouteData
{
    /**
     * @throws ValueNotSet
     */
    public function get(string $id): mixed;

    public function has(string $id): bool;

    public function try(string $id, mixed $default = null): mixed;

    public function mergeWith(RouteData $other): RouteData;

    /**
     * @return array<mixed>
     */
    public function toArray(): array;
}
