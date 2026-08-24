<?php

declare(strict_types=1);

namespace LesHttp\Middleware\Route\Handler\Response\ClientError;

use Override;
use LesHttp\Middleware\Route\Handler\Response\AbstractHandleResponse;

/**
 * @psalm-immutable
 */
final class NotFoundHandleResponse extends AbstractHandleResponse implements ClientErrorHandleResponse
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
        $this->code = 404;

        parent::__construct($headers);
    }
}
