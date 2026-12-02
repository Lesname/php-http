<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Builder\Exception;

use LesHttp\Exception\HttpException;

/**
 * @psalm-immutable
 */
interface CannotBuild extends HttpException
{
}
