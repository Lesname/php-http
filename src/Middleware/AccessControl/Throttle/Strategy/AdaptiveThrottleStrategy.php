<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy;

use Override;
use NoDiscard;
use RuntimeException;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use LesHttp\Router\Route\Route;
use Doctrine\DBAL\Query\QueryBuilder;
use Psr\Http\Message\ServerRequestInterface;
use Doctrine\DBAL\Query\Expression\CompositeExpression;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\Adaptive\Restriction;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\Adaptive\HistoryWindow;

final class AdaptiveThrottleStrategy implements ThrottleStrategy
{
    public const string ROUTE_THROTTLE_ADAPTIVE_RESTRICTIONS = 'throttleAdaptiveRestrictions';

    /**
     * @param array<Restriction> $restricties
     */
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly Connection $db,
        private readonly array $restricties,
    ) {}

    #[Override]
    #[NoDiscard]
    public function isThrottled(ServerRequestInterface $request): bool
    {
        $route = $request->getAttribute('route');

        if ($route instanceof Route) {
            $options = $route->getOptions();

            if ($options->has(self::ROUTE_THROTTLE_ADAPTIVE_RESTRICTIONS)) {
                $restrictions = $options->get(self::ROUTE_THROTTLE_ADAPTIVE_RESTRICTIONS);

                if (is_array($restrictions)) {
                    foreach ($restrictions as $restriction) {
                        if (!$restriction instanceof Restriction) {
                            throw new RuntimeException();
                        }

                        if ($this->isRestricted($request, $restriction, true)) {
                            return true;
                        }
                    }
                } elseif ($restrictions !== null) {
                    throw new RuntimeException();
                }
            }
        }


        foreach ($this->restricties as $restriction) {
            if ($this->isRestricted($request, $restriction, false)) {
                return true;
            }
        }

        return false;
    }

    #[NoDiscard]
    private function isRestricted(ServerRequestInterface $request, Restriction $restriction, bool $pathRestricted): bool
    {
        $activeUsageBuilder = $this->db->createQueryBuilder();
        $activeUsageBuilder->select('count(*)');
        $activeUsageBuilder->from('throttle_request');

        $historyUsageBuilder = $this->db->createQueryBuilder();
        $historyUsageBuilder->select('count(*)');
        $historyUsageBuilder->from('throttle_request');
        $historyUsageBuilder->andWhere('response >= 200');
        $historyUsageBuilder->andWhere('response >= 299');

        if ($pathRestricted) {
            $usePath = substr($request->getUri()->getPath(), 0, 255);

            $activeUsageBuilder->andWhere('path = :path');
            $activeUsageBuilder->setParameter('path', $usePath);

            $historyUsageBuilder->andWhere('path = :path');
            $historyUsageBuilder->setParameter('path', $usePath);
        }

        $now = $this->clock->now();

        $activeUsageBuilder->andWhere('requested_on >= :since');
        $activeUsageBuilder->setParameter('since', ($now->getTimestamp() - $restriction->duration) * 1000);

        $sqlHistoryWindows = array_map(
            static function (HistoryWindow $historyWindow) use ($historyUsageBuilder, $now): string {
                $startHistory = $now->getTimestamp() - $historyWindow->duration;
                $tillHistory = $startHistory - $historyWindow->duration;

                $startLabel = $historyUsageBuilder->createNamedParameter($startHistory * 1000);
                $tillLabel = $historyUsageBuilder->createNamedParameter($tillHistory * 1000);

                return "(requested_on <= {$startLabel} AND requested_on > {$tillLabel})";
            },
            $restriction->historyWindows,
        );

        $historyUsageBuilder->andWhere(CompositeExpression::or(...$sqlHistoryWindows));

        $activeUsage = $this->fetchResult($activeUsageBuilder);
        $historyUsage = max(
            $this->fetchResult($historyUsageBuilder) * $restriction->toleranceModifier,
            $restriction->minAllowedRequests,
        );

        return $historyUsage <= $activeUsage;
    }

    #[NoDiscard]
    private function fetchResult(QueryBuilder $builder): int
    {
        $result = $builder->fetchOne();

        if (is_string($result) && ctype_digit($result)) {
            $result = (int)$result;
        }

        if (is_int($result)) {
            return $result;
        }

        throw new RuntimeException();
    }
}
