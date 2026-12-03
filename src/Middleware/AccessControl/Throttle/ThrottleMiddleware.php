<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle;

use Override;
use Throwable;
use JsonException;
use RuntimeException;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Connection;
use LesHttp\Router\Route\Route;
use LesHttp\Response\ErrorResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use LesValueObject\Composite\ForeignReference;
use Psr\Http\Message\ResponseFactoryInterface;
use LesHttp\Router\Route\Data\Exception\ValueNotSet;
use LesHttp\Middleware\AccessControl\Throttle\Parameter\By;
use LesHttp\Middleware\AccessControl\Throttle\Parameter\Limit;

final class ThrottleMiddleware implements MiddlewareInterface
{
    private const string SELECT_HISTORY_USAGE_QUERY = <<<'SQL'
greatest(
    coalesce(
        sum(
            case 
                when floor(response / 100) = 4 then 4
                else 1 
            end
        ),
        0
    ) / 4, 
    :history_start
) * :usage_modifier
SQL;

    private const string SELECT_CURRENT_USAGE_QUERY = <<<'SQL'
coalesce(
    sum(
        case 
            when floor(response / 100) = 4 then 4
            else 1
        end
    ), 
    0
)
SQL;

    /** @var array<Limit> */
    private readonly array $limits;

    public const string ROUTE_KEY = 'throttle';

    /**
     * @param array<array{duration: int, points: int, action?: string, by?: By}|Limit> $limits
     *
     * @psalm-mutation-free
     */
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly Connection $connection,
        array $limits,
        private readonly int $usageModifier,
        private readonly string $ipField = 'REMOTE_ADDR',
        private readonly int $historyStart = 500,
    ) {
        assert(count($limits) > 0);

        $this->limits = array_map(
            static function (array|Limit $limit): Limit {
                if (is_array($limit)) {
                    $limit = new Limit(...$limit);
                }

                return $limit;
            },
            $limits,
        );
    }

    /**
     * @throws Exception
     * @throws JsonException
     */
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->isThrottled($request)) {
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

        try {
            $response = $handler->handle($request);
        } catch (Throwable $e) {
            $this->logRequest($request);

            throw $e;
        }

        $this->logRequest($request, $response);

        return $response;
    }

    /**
     * @throws Exception
     */
    private function isThrottled(ServerRequestInterface $request): bool
    {
        if ($this->isThrottledByLimits($request)) {
            return true;
        }

        if ($this->isThrottledByUsage()) {
            return true;
        }

        return false;
    }

    /**
     * @throws Exception
     * @throws ValueNotSet
     */
    private function isThrottledByLimits(ServerRequestInterface $request): bool
    {
        $identity = $this->getIdentityFromRequest($request);
        $ip = $this->getIpFromRequest($request);

        $pointSelect = <<<'SQL'
coalesce(
    SUM(
        case
            when floor(response / 100) = 2 THEN 1
            when floor(response / 100) = 4 then 7
            when floor(response / 100) = 5 then 3
            else 5
        end
    ),
    9
)
SQL;

        $now = (int)floor(microtime(true) * 1_000.0);

        $builder = $this->connection->createQueryBuilder();
        $builder->select($pointSelect)->from('throttle_request');

        if ($identity !== null) {
            $builder
                ->andWhere('identity = :identity')
                ->setParameter('identity', $identity);
        } elseif ($ip !== null) {
            $builder
                ->andWhere('ip = :ip')
                ->setParameter('ip', $ip);
        } else {
            throw new RuntimeException('No identity and ip detected');
        }

        foreach ($this->getLimits($request) as $limit) {
            $limitBuilder = clone $builder;

            // @phpstan-ignore property.deprecated
            if ($limit->action !== null) {
                // @phpstan-ignore property.deprecated
                if ($limit->action !== $this->getActionFromRequest($request)) {
                    continue;
                }

                $limitBuilder
                    ->andWhere('action = :action')
                    ->setParameter('action', $this->getActionFromRequest($request));
            }

            if ($limit->by !== null) {
                if (
                    ($limit->by === By::Identity && $identity === null)
                    ||
                    ($limit->by === By::Guest && $identity !== null)
                ) {
                    continue;
                }
            }

            $points = $limitBuilder
                ->andWhere('requested_on >= :since')
                ->setParameter('since', $now - ($limit->duration * 1_000))
                ->fetchOne();

            assert((is_string($points) && ctype_digit($points)) || is_int($points));

            if ($points >= $limit->points) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return iterable<Limit>
     *
     * @throws ValueNotSet
     */
    private function getLimits(ServerRequestInterface $request): iterable
    {
        $route = $request->getAttribute('route');

        if ($route instanceof Route) {
            $options = $route->getOptions();

            if ($options->has(self::ROUTE_KEY)) {
                $routeConfig = $options->get(self::ROUTE_KEY);

                if (is_array($routeConfig)) {
                    assert(is_iterable($routeConfig['limits']));

                    foreach ($routeConfig['limits'] as $limit) {
                        if (!$limit instanceof Limit) {
                            throw new RuntimeException();
                        }

                        yield $limit;
                    }
                }
            }
        }

        yield from $this->limits;
    }

    /**
     * @throws Exception
     */
    private function isThrottledByUsage(): bool
    {
        $builder = $this->connection->createQueryBuilder();
        $builder->from('throttle_request', 'tr');

        $historyUsageBuilder = clone $builder;
        $historyUsageBuilder->select(self::SELECT_HISTORY_USAGE_QUERY);
        $historyUsageBuilder->setParameter('history_start', $this->historyStart);
        $historyUsageBuilder->setParameter('usage_modifier', $this->usageModifier);

        $currentUsageBuilder = clone $builder;
        $currentUsageBuilder->select(self::SELECT_CURRENT_USAGE_QUERY);
        $currentUsageBuilder->setParameter('till', (time() - 900) * 1000);

        $currentUsageBuilder->andWhere('tr.requested_on >= :till');

        for ($day = 1; $day <= 7; $day += 1) {
            $whereRange = <<<SQL
(
    tr.requested_on >= :day_{$day}_greater 
    AND
    tr.requested_on <= :day_{$day}_lower 
)
SQL;
            $historyUsageBuilder->orWhere($whereRange);

            $historyUsageBuilder->setParameter("day_{$day}_greater", (time() - (86400 * $day) - 900) * 1000);
            $historyUsageBuilder->setParameter("day_{$day}_lower", (time() - (86400 * $day) + 900) * 1000);
        }

        return $historyUsageBuilder->fetchOne() <= $currentUsageBuilder->fetchOne();
    }

    /**
     * @throws Exception
     */
    private function logRequest(ServerRequestInterface $request, ?ResponseInterface $response = null): void
    {
        if (strtolower($request->getMethod()) === 'options') {
            return;
        }

        $builder = $this->connection->createQueryBuilder();
        $builder
            ->setValue('action', ':action')
            ->setParameter('action', $this->getActionFromRequest($request))
            ->setValue('identity', ':identity')
            ->setParameter('identity', $this->getIdentityFromRequest($request))
            ->setValue('ip', ':ip')
            ->setParameter('ip', $this->getIpFromRequest($request))
            ->setValue('requested_on', ':requested_on')
            ->setParameter('requested_on', (int)floor(microtime(true) * 1000.0))
            ->setValue('response', ':response')
            ->setParameter('response', $response ? $response->getStatusCode() : 500)
            ->insert('throttle_request')
            ->executeStatement();
    }

    private function getActionFromRequest(ServerRequestInterface $request): string
    {
        $path = $request->getUri()->getPath();
        $position = strrpos($path, '/');

        $action = is_int($position)
            ? substr($path, $position + 1)
            : $path;

        return substr($action, 0, 60);
    }

    private function getIdentityFromRequest(ServerRequestInterface $request): ?string
    {
        $identity = $request->getAttribute('identity');
        assert($identity === null || $identity instanceof ForeignReference);

        return $identity instanceof ForeignReference
            ? (string)$identity
            : null;
    }

    private function getIpFromRequest(ServerRequestInterface $request): ?string
    {
        $ip = $request->getServerParams()[$this->ipField] ?? null;
        assert(is_string($ip) || is_null($ip));

        return $ip;
    }
}
