<?php

declare(strict_types=1);

namespace LesHttp\Middleware\Route\Handler\Response;

use Override;

/**
 * @psalm-immutable
 *
 * @deprecated use Success\CreatedHandleResponse
 */
final class CreatedHandleResponse extends AbstractHandleResponse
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
        $this->code = 201;

        parent::__construct($headers);
    }
}
