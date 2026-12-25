<?php

declare(strict_types=1);

namespace LesHttp\Router\Route;

use NoDiscard;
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
    #[NoDiscard]
    public function getMethod(): string;

    /**
     * @return non-empty-string
     */
    #[NoDiscard]
    public function getPath(): string;

    /**
     * @throws OptionNotSet
     *
     * @deprecated use getOptions()->get()
     */
    #[NoDiscard]
    public function getOption(string $key): mixed;

    /**
     * @deprecated use getOptions()->has()
     */
    #[NoDiscard]
    public function hasOption(string $key): bool;

    #[NoDiscard]
    public function getOptions(): RouteData;

    /**
     * @return array<mixed>
     *
     * @deprecated use getOptions()->toArray()
     */
    #[NoDiscard]
    public function toArray(): array;
}
