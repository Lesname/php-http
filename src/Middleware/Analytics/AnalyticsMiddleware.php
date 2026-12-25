<?php

declare(strict_types=1);

namespace LesHttp\Middleware\Analytics;

use Override;
use NoDiscard;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use JsonException;
use LesValueObject\Composite\ForeignReference;
use LesValueObject\Number\Exception\MaxOutBounds;
use LesValueObject\Number\Exception\MinOutBounds;
use LesValueObject\Number\Int\Date\MilliTimestamp;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;
use LesValueObject\Number\Exception\NotMultipleOf;

final class AnalyticsMiddleware implements MiddlewareInterface
{
    /**
     * @psalm-mutation-free
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly string $service,
        private readonly ?MilliTimestamp $now = null,
        private readonly string $ipField = 'REMOTE_ADDR',
    ) {}

    /**
     * @throws MinOutBounds
     * @throws Exception
     * @throws JsonException
     * @throws MaxOutBounds
     */
    #[Override]
    #[NoDiscard]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (in_array(strtolower($request->getMethod()), ['options', 'head'], true)) {
            return $handler->handle($request);
        }

        try {
            $response = $handler->handle($request);
        } catch (Throwable $e) {
            $this->log($e, $request);

            throw $e;
        }

        $this->log($response, $request);

        return $response;
    }

    /**
     * @throws Exception
     * @throws JsonException
     * @throws MaxOutBounds
     * @throws MinOutBounds
     * @throws NotMultipleOf
     */
    private function log(ResponseInterface | Throwable $result, ServerRequestInterface $request): void
    {
        $startTime = $this->getStartTimeFromRequest($request);

        if ($result instanceof Throwable) {
            $error = json_encode(
                [
                    'throwable' => $result->getMessage(),
                    'class' => get_debug_type($result),
                ],
                JSON_THROW_ON_ERROR,
            );
            $response = 500;
        } else {
            $response = $result->getStatusCode();

            if ($response >= 400) {
                $error = strtolower($result->getHeaderLine('content-type')) !== 'application/json'
                    ? json_encode((string)$result->getBody(), JSON_THROW_ON_ERROR)
                    : (string)$result->getBody();
            } else {
                $error = null;
            }
        }

        $now = $this->now ?? new MilliTimestamp((int)floor(microtime(true) * 1_000.0));

        $builder = $this->connection->createQueryBuilder();
        $builder
            ->setValue('service', ':service')
            ->setParameter('service', $this->service)
            ->setValue('action', ':action')
            ->setParameter('action', $this->getAction($request))
            ->setValue('identity', ':identity')
            ->setParameter('identity', $this->getIdentityFromRequest($request))
            ->setValue('ip', ':ip')
            ->setParameter('ip', $this->getIpFromRequest($request))
            ->setValue('user_agent', ':user_agent')
            ->setParameter('user_agent', $this->getUserAgentFromRequest($request))
            ->setValue('requested_on', ':requested_on')
            ->setParameter('requested_on', $startTime)
            ->setValue('duration', ':duration')
            ->setParameter('duration', $now->value - $startTime)
            ->setValue('response', ':response')
            ->setParameter('response', $response)
            ->setValue('error', ':error')
            ->setParameter('error', $error)
            ->insert('request')
            ->executeStatement();
    }

    #[NoDiscard]
    private function getAction(ServerRequestInterface $request): string
    {
        $path = $request->getUri()->getPath();
        $position = strrpos($path, '/');

        $action = is_int($position)
            ? substr($path, $position + 1)
            : $path;

        return substr($action, 0, 60);
    }

    #[NoDiscard]
    private function getIpFromRequest(ServerRequestInterface $request): ?string
    {
        if ($this->ipField !== 'REMOTE_ADDR') {
            trigger_error('IP will be moved to ip middleware', E_USER_DEPRECATED);
        }

        $ip = $request->getServerParams()[$this->ipField] ?? null;
        assert(is_string($ip) || is_null($ip));

        return $ip;
    }

    #[NoDiscard]
    private function getUserAgentFromRequest(ServerRequestInterface $request): ?string
    {
        $userAgent = $request->getHeaderLine('user-agent');

        return mb_substr(trim($userAgent), 0, 255) ?: null;
    }

    #[NoDiscard]
    private function getIdentityFromRequest(ServerRequestInterface $request): ?string
    {
        $identity = $request->getAttribute('identity');
        assert($identity === null || $identity instanceof ForeignReference);

        return $identity instanceof ForeignReference
            ? (string)$identity
            : null;
    }

    #[NoDiscard]
    private function getStartTimeFromRequest(ServerRequestInterface $request): int
    {
        $startTime = $request->getServerParams()['REQUEST_TIME_FLOAT'];
        assert(is_float($startTime));

        return (int)floor($startTime * 1000.0);
    }
}
