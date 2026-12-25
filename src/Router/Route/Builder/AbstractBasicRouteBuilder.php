<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Builder;

use Override;
use NoDiscard;
use LesHttp\Router\Route\Route;
use LesHttp\Router\Route\ArrayRoute;
use LesHttp\Router\Route\Data\RouteData;
use LesHttp\Router\Route\Data\ArrayRouteData;
use LesHttp\Router\Route\Builder\Exception\PathMissing;
use LesHttp\Router\Route\Builder\Exception\MethodMissing;

abstract class AbstractBasicRouteBuilder implements RouteBuilder
{
    /**
     * @param non-empty-string|null $method
     * @param non-empty-string|null $path
     * @param array<string, mixed> $options
     */
    public function __construct(
        protected readonly ?string $method = null,
        protected readonly ?string $path = null,
        protected readonly array $options = [],
    ) {}

    /**
     * @param non-empty-string $method
     */
    #[NoDiscard]
    public function withMethod(string $method): self
    {
        return clone ($this, ['method' => $method]);
    }

    /**
     * @param non-empty-string $path
     */
    #[NoDiscard]
    public function withPath(string $path): self
    {
        return clone ($this, ['path' => $path]);
    }

    /**
     * @param non-empty-string $key
     */
    #[NoDiscard]
    public function withAddedOption(string $key, mixed $value): self
    {
        $options = $this->options;
        $options[$key] = $value;

        return clone ($this, ['options' => $options]);
    }

    /**
     * @throws MethodMissing
     * @throws PathMissing
     */
    #[Override]
    #[NoDiscard]
    public function build(): Route
    {
        if ($this->method === null) {
            throw new MethodMissing();
        }

        if ($this->path === null) {
            throw new PathMissing();
        }

        return new ArrayRoute($this->method, $this->path, $this->buildOptions());
    }

    #[NoDiscard]
    protected function buildOptions(): RouteData
    {
        return new ArrayRouteData($this->options);
    }
}
