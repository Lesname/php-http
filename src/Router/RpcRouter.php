<?php

declare(strict_types=1);

namespace LesHttp\Router;

use Override;
use NoDiscard;
use LesHttp\Router\Route\Route;
use LesHttp\Router\Route\ArrayRoute;
use Psr\Http\Message\RequestInterface;
use LesHttp\Router\Route\Data\ArrayRouteData;
use LesDocumentor\Route\Document\Property\Method;

/**
 * @todo drop need for post mapping
 *
 * @psalm-mutable
 */
final class RpcRouter implements Router
{
    /**
     * @param array<string, array<mixed>|Route> $routes
     *
     * @psalm-mutation-free
     */
    public function __construct(
        private readonly array $routes,
    ) {}

    /**
     * @psalm-impure
     */
    #[Override]
    #[NoDiscard]
    public function match(RequestInterface $request): ?Route
    {
        $method = strtolower($request->getMethod());

        $path = $request->getUri()->getPath();

        if (isset($this->routes["{$method}:{$path}"])) {
            $match = $this->routes["{$method}:{$path}"];

            if ($match instanceof Route) {
                return $match;
            }

            trigger_error('Array as route is being deprecated', E_USER_DEPRECATED);

            assert(strlen($method) > 0);
            assert(strlen($path) > 0);

            return new ArrayRoute(
                $method,
                $path,
                new ArrayRouteData($match),
            );
        }

        if ($method === Method::Post->value) {
            $tryMethods = [
                Method::Query->value,
                Method::Delete->value,
                Method::Patch->value,
                Method::Put->value,
            ];

            foreach ($tryMethods as $tryMethod) {
                if (isset($this->routes["{$tryMethod}:{$path}"])) {
                    $match = $this->routes["{$tryMethod}:{$path}"];

                    if ($match instanceof Route) {
                        return $match;
                    }

                    assert(strlen($path) > 0);

                    return new ArrayRoute(
                        $tryMethod,
                        $path,
                        new ArrayRouteData($match),
                    );
                }
            }
        }

        return null;
    }
}
