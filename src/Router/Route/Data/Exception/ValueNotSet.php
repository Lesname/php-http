<?php

declare(strict_types=1);

namespace LesHttp\Router\Route\Data\Exception;

use LesHttp\Exception\AbstractHttpException;

/**
 * @psalm-immutable
 */
final class ValueNotSet extends AbstractHttpException
{
    public function __construct(public readonly string $id)
    {
        parent::__construct("No value for '{$id}'");
    }
}
