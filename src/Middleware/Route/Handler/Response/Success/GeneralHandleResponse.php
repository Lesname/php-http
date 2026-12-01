<?php

declare(strict_types=1);

namespace LesHttp\Middleware\Route\Handler\Response\Success;

use Override;
use LesHttp\Middleware\Route\Handler\Response\AbstractHandleResponse;

/**
 * @psalm-immutable
 */
final class GeneralHandleResponse extends AbstractHandleResponse implements SuccessHandleResponse
{
    #[Override]
    public readonly int $code;

    /**
     * @param array<string, string> $headers
     *
     * @psalm-pure
     */
    public function __construct(
        #[Override]
        public readonly mixed $body,
        array $headers = []
    ) {
        $this->code = 200;

        parent::__construct($headers);
    }
}
