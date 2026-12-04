<?php

declare(strict_types=1);

namespace LesHttp\Handler\Exception;

use LesHttp\Exception\AbstractHttpException;

/**
 * @psalm-immutable
 */
final class HandlerSettingsExpected extends AbstractHttpException
{
    public function __construct(public readonly mixed $gotten)
    {
        parent::__construct(
            sprintf(
                'Expected HandlerSettings, gotten %s',
                get_debug_type($this->gotten),
            ),
        );
    }
}
