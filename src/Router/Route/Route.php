<?php

declare(strict_types=1);

namespace LesHttp\Router\Route;

use LesHttp\Router\Route\Exception\OptionNotSet;
use LesHttp\Router\Route\Data\RouteData;

/**
 * @psalm-immutable
 */
interface Route
{
    /**
     * @return non-empty-string
     */
    public function getMethod(): string;

    /**
     * @return non-empty-string
     */
    public function getPath(): string;

    /**
     * @throws OptionNotSet
     *
     * @deprecated use getOptions()->get()
     */
    public function getOption(string $key): mixed;

    /**
     * @deprecated use getOptions()->has()
     */
    public function hasOption(string $key): bool;

    public function getOptions(): RouteData;

    /**
     * @return array<mixed>
     *
     * @deprecated use getOptions()->toArray()
     */
    public function toArray(): array;
}
