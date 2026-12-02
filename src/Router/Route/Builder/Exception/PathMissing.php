<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Builder\Exception;

use LesHttp\Exception\AbstractHttpException;

/**
 * @psalm-immutable
 */
final class PathMissing extends AbstractHttpException implements CannotBuild
{
}
