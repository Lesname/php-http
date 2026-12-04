<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Data;

use Override;
use LesHttp\Router\Route\Data\Exception\ValueNotSet;

/**
 * @psalm-immutable
 */
final class ArrayRouteData extends AbstractRouteData
{
    /**
     * @param array<mixed> $data
     */
    public function __construct(private readonly array $data)
    {}

    #[Override]
    public function get(string $id): mixed
    {
        if (!array_key_exists($id, $this->data)) {
            throw new ValueNotSet($id);
        }

        return $this->data[$id];
    }

    #[Override]
    public function has(string $id): bool
    {
        return array_key_exists($id, $this->data);
    }

    #[Override]
    public function try(string $id, mixed $default = null): mixed
    {
        if (!array_key_exists($id, $this->data)) {
            return $default;
        }

        return $this->data[$id];
    }

    /**
     * @return array<mixed>
     */
    #[Override]
    public function toArray(): array
    {
        return $this->data;
    }
}
