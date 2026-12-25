<?php

declare(strict_types=1);

namespace LesHttp\Middleware\Input;

use Override;
use NoDiscard;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use LesHttp\Middleware\Input\Exception\NoIpDetected;

final class IpMiddleware implements MiddlewareInterface
{
    public const string REQUEST_ATTRIBUTE_KEY = 'ip';

    public const string DEFAULT_IP_FIELD = 'REMOTE_ADDR';

    public function __construct(
        private readonly string $ipField = self::DEFAULT_IP_FIELD,
    ) {}

    /**
     * @throws NoIpDetected
     */
    #[Override]
    #[NoDiscard]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $serverParameters = $request->getServerParams();

        if (!isset($serverParameters[$this->ipField])) {
            throw new NoIpDetected();
        }

        $request = $request
            ->withAttribute(
                self::REQUEST_ATTRIBUTE_KEY,
                $serverParameters[$this->ipField],
            );

        return $handler->handle($request);
    }
}
