<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Data;

use Override;
use LesHttp\Router\Route\Data\Exception\ValueNotSet;

/**
 * @psalm-immutable
 */
final class MergedRouteData extends AbstractRouteData
{
    /**
     * @param non-empty-list<RouteData> $collection
     */
    public function __construct(
        private readonly array $collection,
    ) {}

    #[Override]
    public function get(string $id): mixed
    {
        foreach ($this->collection as $item) {
            if ($item->has($id)) {
                return $item->get($id);
            }
        }

        throw new ValueNotSet($id);
    }

    #[Override]
    public function has(string $id): bool
    {
        return array_any($this->collection, fn($item) => $item->has($id));
    }

    #[Override]
    public function try(string $id, mixed $default = null): mixed
    {
        foreach ($this->collection as $item) {
            if ($item->has($id)) {
                return $item->get($id);
            }
        }

        return $default;
    }

    #[Override]
    public function toArray(): array
    {
        $array = [];

        foreach ($this->collection as $item) {
            $array += $item->toArray();
        }

        return $array;
    }
}
