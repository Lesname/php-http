<?php

declare(strict_types=1);

namespace LesHttp\Middleware\Input\Exception;

use LesHttp\Exception\AbstractHttpException;

/**
 * @psalm-immutable
 */
final class NoIpDetected extends AbstractHttpException
{
}
