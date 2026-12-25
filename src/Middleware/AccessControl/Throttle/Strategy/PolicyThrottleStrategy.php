<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Strategy;

use Override;
use NoDiscard;
use RuntimeException;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use LesHttp\Router\Route\Route;
use LesHttp\Middleware\Input\IpMiddleware;
use Psr\Http\Message\ServerRequestInterface;
use LesValueObject\Composite\ForeignReference;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\Policy\Target;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\Policy\Restriction;

final class PolicyThrottleStrategy implements ThrottleStrategy
{
    public const string ROUTE_THROTTLE_POLICY_RESTRICTIONS = 'throttlePolicyRestrictions';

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

            if ($options->has(self::ROUTE_THROTTLE_POLICY_RESTRICTIONS)) {
                $restrictions = $options->get(self::ROUTE_THROTTLE_POLICY_RESTRICTIONS);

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
        } elseif ($route !== null) {
            throw new RuntimeException();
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
        $now = $this->clock->now();
        $builder = $this->db->createQueryBuilder();
        $builder
            ->select('count(*)')
            ->from('throttle_request')
            ->andWhere('requested_on >= :since')
            ->setParameter('since', ($now->getTimestamp() - $restriction->duration) * 1_000);

        if ($pathRestricted) {
            $builder
                ->andWhere('path = :path')
                ->setParameter('path', substr($request->getUri()->getPath(), 0, 255));
        }

        if ($restriction->target === Target::Identity) {
            $identity = $request->getAttribute('identity.reference');

            if ($identity === null) {
                return false;
            } elseif (!$identity instanceof ForeignReference) {
                throw new RuntimeException();
            }

            $builder
                ->andWhere('identity = :identity')
                ->setParameter('identity', (string)$identity);
        } elseif ($restriction->target === Target::Ip) {
            $ip = $request->getAttribute(IpMiddleware::REQUEST_ATTRIBUTE_KEY);

            if (!is_string($ip)) {
                throw new RuntimeException();
            }

            $builder
                ->andWhere('ip = :ip')
                ->setParameter('ip', $ip);
        } else {
            throw new RuntimeException();
        }

        return $builder->fetchOne() > $restriction->requests;
    }
}
