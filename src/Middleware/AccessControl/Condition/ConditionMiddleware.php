<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Condition;

use Override;
use NoDiscard;
use JsonException;
use RuntimeException;
use LesHttp\Router\Route\Route;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use LesHttp\Middleware\Exception\NoRouteSet;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Container\ContainerExceptionInterface;
use LesHttp\Router\Route\Data\Exception\ValueNotSet;
use Symfony\Contracts\Translation\TranslatorInterface;
use LesHttp\Middleware\AccessControl\Condition\Constraint\ConditionConstraint;
use LesHttp\Middleware\AccessControl\Condition\Constraint\Result\ConditionConstraintResult;
use LesHttp\Middleware\AccessControl\Condition\Constraint\Result\UnsatisfiedConditionConstraintResult;

final class ConditionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly TranslatorInterface $translator,
        private readonly ContainerInterface $container,
    ) {}

    /**
     * @throws ContainerExceptionInterface
     * @throws JsonException
     * @throws NoRouteSet
     * @throws NotFoundExceptionInterface
     * @throws ValueNotSet
     */
    #[Override]
    #[NoDiscard]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $route = $request->getAttribute('route');

        if (!$route instanceof Route) {
            throw new NoRouteSet();
        }


        foreach ($this->getConditions($route) as $condition) {
            $result = $condition->satisfies($request);

            if (!$result->isSatisfied()) {
                $locale = $this->getUseLocale($request);

                $json = json_encode(
                    [
                        'message' => $this->translator->trans('condition.notSatisfied'),
                        'code' => 'conditionNotSatisfied',
                        'data' => $this->translate($result, $locale),
                    ],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
                );

                return $this
                    ->responseFactory
                    ->createResponse($result->getCategory()->getHttpCode())
                    ->withHeader('content-type', 'application/json')
                    ->withBody($this->streamFactory->createStream($json));
            }
        }

        return $handler->handle($request);
    }

    /**
     * @return iterable<ConditionConstraint>
     *
     * @throws NotFoundExceptionInterface
     * @throws ValueNotSet
     * @throws ContainerExceptionInterface
     */
    #[NoDiscard]
    private function getConditions(Route $route): iterable
    {
        $options = $route->getOptions();
        $conditions = $options->get('conditions');

        if (!is_array($conditions)) {
            throw new RuntimeException();
        }

        foreach ($conditions as $condition) {
            if (is_string($condition)) {
                $condition = $this->container->get($condition);
            }

            if ($condition instanceof ConditionConstraint) {
                yield $condition;

                continue;
            }

            throw new RuntimeException();
        }
    }

    #[NoDiscard]
    private function translate(ConditionConstraintResult $result, string $locale): mixed
    {
        if ($result instanceof UnsatisfiedConditionConstraintResult) {
            $translatorContext = [];

            foreach ($result->context as $key => $value) {
                $translatorContext["%{$key}%"] = $value;
            }

            return [
                'code' => $result->code,
                'context' => $result->context,
                'message' => $this->translator->trans(
                    "condition.{$result->code}",
                    $translatorContext,
                    locale: $locale,
                ),
            ];
        }

        return $result;
    }

    #[NoDiscard]
    private function getUseLocale(ServerRequestInterface $request): string
    {
        $useLocale = $request->getAttribute('useLocale');
        assert(is_string($useLocale) || $useLocale === null);

        return is_string($useLocale)
            ? $useLocale
            : $this->translator->getLocale();
    }
}
