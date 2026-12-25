<?php

declare(strict_types=1);

namespace LesHttp\Router\Route;

use Override;
use NoDiscard;
use LesHttp\Router\Route\Data\RouteData;
use LesHttp\Router\Route\Data\ArrayRouteData;
use LesHttp\Router\Route\Exception\OptionNotSet;
use LesHttp\Router\Route\Data\Exception\ValueNotSet;

/**
 * @psalm-immutable
 */
final class ArrayRoute implements Route
{
    private readonly RouteData $options;

    /**
     * @param non-empty-string $method,
     * @param non-empty-string $path
     * @param array<mixed>|RouteData $options
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        RouteData|array $options,
    ) {
        $this->options = is_array($options)
            ? new ArrayRouteData($options)
            : $options;
    }

    /**
     * @return non-empty-string
     */
    #[Override]
    #[NoDiscard]
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * @return non-empty-string
     */
    #[Override]
    #[NoDiscard]
    public function getPath(): string
    {
        return $this->path;
    }

    #[Override]
    #[NoDiscard]
    public function getOptions(): RouteData
    {
        return $this->options;
    }

    #[Override]
    #[NoDiscard]
    public function getOption(string $key): mixed
    {
        try {
            return $this->getOptions()->get($key);
        } catch (ValueNotSet) {
            throw new OptionNotSet($key);
        }
    }

    #[Override]
    #[NoDiscard]
    public function hasOption(string $key): bool
    {
        return $this->getOptions()->has($key);
    }

    /**
     * @return array<mixed>
     */
    #[Override]
    #[NoDiscard]
    public function toArray(): array
    {
        return $this->getOptions()->toArray();
    }
}
