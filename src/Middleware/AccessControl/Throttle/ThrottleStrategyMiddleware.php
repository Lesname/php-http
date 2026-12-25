<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle;

use Override;
use NoDiscard;
use JsonException;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use LesHttp\Response\ErrorResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use LesValueObject\Composite\ForeignReference;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\ThrottleStrategy;

final class ThrottleStrategyMiddleware implements MiddlewareInterface
{
    /**
     * @param array<ThrottleStrategy> $strategies
     */
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly ClockInterface $clock,
        private readonly Connection $db,
        private readonly array $strategies,
    ) {}

    /**
     * @throws JsonException
     */
    #[Override]
    #[NoDiscard]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->isThrottled($request)) {
                return $this->createThrottledResponse();
            }
        }

        $response = $handler->handle($request);

        $this->logRequest($request, $response);

        return $response;
    }

    /**
     * @throws JsonException
     */
    #[NoDiscard]
    private function createThrottledResponse(): ResponseInterface
    {
        $stream = $this->streamFactory->createStream(
            json_encode(
                new ErrorResponse(
                    'Too many requests',
                    'throttle.tooManyRequests',
                ),
                flags: JSON_THROW_ON_ERROR,
            ),
        );

        return $this
            ->responseFactory
            ->createResponse(429)
            ->withAddedHeader('content-type', 'application/json')
            ->withBody($stream);
    }

    private function logRequest(ServerRequestInterface $request, ResponseInterface $response): void
    {
        $now = $this->clock->now();

        $builder = $this->db->createQueryBuilder();
        $builder
            ->setValue('path', ':path')
            ->setParameter('path', substr($request->getUri()->getPath(), 0, 255))
            ->setValue('identity', ':identity')
            ->setParameter('identity', $this->getIdentityFromRequest($request))
            ->setValue('ip', ':ip')
            ->setParameter('ip', $this->getIpFromRequest($request))
            ->setValue('requested_on', ':requested_on')
            ->setParameter('requested_on', $now->format('Uv'))
            ->setValue('response', ':response')
            ->setParameter('response', $response->getStatusCode())
            ->insert('throttle_request')
            ->executeStatement();
    }

    #[NoDiscard]
    private function getIdentityFromRequest(ServerRequestInterface $request): ?string
    {
        $identity = $request->getAttribute('identity.reference');
        $identity ??= $request->getAttribute('identity');
        assert($identity === null || $identity instanceof ForeignReference);

        return $identity instanceof ForeignReference
            ? (string)$identity
            : null;
    }

    #[NoDiscard]
    private function getIpFromRequest(ServerRequestInterface $request): ?string
    {
        $ip = $request->getAttribute('ip');
        assert(is_string($ip) || is_null($ip));

        return $ip;
    }
}
