<?php

declare(strict_types=1);

namespace LesHttp\Config;

use NoDiscard;
use LesHttp\Router\Router;
use LesHttp\Router\RpcRouter;
use LesHttp\Router\RpcRouterFactory;
use Nyholm\Psr7\Factory\Psr17Factory;
use LesHttp\Handler\MiddlewarePipeline;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Message\UriFactoryInterface;
use LesHttp\Middleware\Input\IpMiddleware;
use Psr\Http\Server\RequestHandlerInterface;
use LesHttp\Middleware\Input\TrimMiddleware;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\RequestFactoryInterface;
use LesHttp\Handler\MiddlewarePipelineFactory;
use LesHttp\Middleware\Route\RouterMiddleware;
use LesHttp\Handler\Parameter\HandlerSettings;
use Psr\Http\Message\ResponseFactoryInterface;
use LesHttp\Middleware\Response\CorsMiddleware;
use LesHttp\Middleware\Route\NoRouteMiddleware;
use LesHttp\Middleware\Locale\LocaleMiddleware;
use LesHttp\Middleware\Route\DispatchMiddleware;
use LesHttp\Middleware\Input\IpMiddlewareFactory;
use LesHttp\Middleware\Input\ValidationMiddleware;
use Psr\Http\Message\UploadedFileFactoryInterface;
use LesHttp\Middleware\Input\Decode\JsonMiddleware;
use Psr\Http\Message\ServerRequestFactoryInterface;
use LesHttp\Middleware\Analytics\AnalyticsMiddleware;
use LesHttp\Middleware\Route\RouterMiddlewareFactory;
use LesHttp\Middleware\Locale\LocaleMiddlewareFactory;
use LesHttp\Middleware\Response\CorsMiddlewareFactory;
use LesHttp\Middleware\Route\NoRouteMiddlewareFactory;
use LesHttp\Middleware\Route\DispatchMiddlewareFactory;
use LesHttp\Middleware\Response\CatchExceptionMiddleware;
use LesHttp\Middleware\Input\ValidationMiddlewareFactory;
use LesHttp\Middleware\Input\Decode\JsonMiddlewareFactory;
use LesHttp\Middleware\Analytics\AnalyticsMiddlewareFactory;
use LesHttp\Middleware\Response\CatchExceptionMiddlewareFactory;
use LesHttp\Middleware\AccessControl\Throttle\ThrottleMiddleware;
use LesHttp\Middleware\AccessControl\Condition\ConditionMiddleware;
use LesHttp\Middleware\AccessControl\Throttle\ThrottleMiddlewareFactory;
use LesHttp\Middleware\AccessControl\Throttle\ThrottleStrategyMiddleware;
use LesHttp\Middleware\AccessControl\Condition\ConditionMiddlewareFactory;
use LesHttp\Middleware\AccessControl\Authorization\AuthorizationMiddleware;
use LesHttp\Middleware\AccessControl\Authentication\AuthenticationMiddleware;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\PolicyThrottleStrategy;
use LesHttp\Middleware\AccessControl\Throttle\ThrottleStrategyMiddlewareFactory;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\AdaptiveThrottleStrategy;
use LesHttp\Middleware\AccessControl\Authorization\AuthorizationMiddlewareFactory;
use LesHttp\Middleware\AccessControl\Authentication\AuthenticationMiddlewareFactory;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\PolicyThrottleStrategyFactory;
use LesHttp\Middleware\AccessControl\Throttle\Strategy\AdaptiveThrottleStrategyFactory;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\GuestAuthorizationConstraint;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\NoOneAuthorizationConstraint;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\AnyOneAuthorizationConstraint;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\AnyIdentityAuthorizationConstraint;

final class ConfigProvider
{
    /**
     * @param class-string<MiddlewareInterface> $useThrottleMiddleware
     */
    public function __construct(
        // @phpstan-ignore classConstant.deprecatedClass
        private readonly string $useThrottleMiddleware = ThrottleMiddleware::class,
    ) {}

    /**
     * @return array<string, mixed>
     */
    #[NoDiscard]
    public function __invoke(): array
    {
        return [
            'translator' => [
                'translation' => [
                    'nl_NL' => [
                        __DIR__ . '/../../resource/translation/nl_NL.php',
                    ],
                    'en_US' => [
                        __DIR__ . '/../../resource/translation/en_US.php',
                    ],
                ],
            ],
            'dependencies' => [
                'aliases' => [
                    Router::class => RpcRouter::class,

                    RequestHandlerInterface::class => MiddlewarePipeline::class,

                    RequestFactoryInterface::class => Psr17Factory::class,
                    ResponseFactoryInterface::class => Psr17Factory::class,
                    ServerRequestFactoryInterface::class => Psr17Factory::class,
                    StreamFactoryInterface::class => Psr17Factory::class,
                    UploadedFileFactoryInterface::class => Psr17Factory::class,
                    UriFactoryInterface::class => Psr17Factory::class,
                ],
                'invokables' => [
                    AnyIdentityAuthorizationConstraint::class => AnyIdentityAuthorizationConstraint::class,
                    AnyOneAuthorizationConstraint::class => AnyOneAuthorizationConstraint::class,
                    GuestAuthorizationConstraint::class => GuestAuthorizationConstraint::class,
                    NoOneAuthorizationConstraint::class => NoOneAuthorizationConstraint::class,

                    TrimMiddleware::class => TrimMiddleware::class,

                    Psr17Factory::class => Psr17Factory::class,
                ],
                'factories' => [
                    RpcRouter::class => RpcRouterFactory::class,

                    MiddlewarePipeline::class => MiddlewarePipelineFactory::class,

                    IpMiddleware::class => IpMiddlewareFactory::class,
                    JsonMiddleware::class => JsonMiddlewareFactory::class,
                    AuthenticationMiddleware::class => AuthenticationMiddlewareFactory::class,
                    AuthorizationMiddleware::class => AuthorizationMiddlewareFactory::class,
                    ConditionMiddleware::class => ConditionMiddlewareFactory::class,
                    // @phpstan-ignore-next-line
                    ThrottleMiddleware::class => ThrottleMiddlewareFactory::class,
                    AnalyticsMiddleware::class => AnalyticsMiddlewareFactory::class,
                    ValidationMiddleware::class => ValidationMiddlewareFactory::class,
                    LocaleMiddleware::class => LocaleMiddlewareFactory::class,
                    CatchExceptionMiddleware::class => CatchExceptionMiddlewareFactory::class,
                    CorsMiddleware::class => CorsMiddlewareFactory::class,
                    DispatchMiddleware::class => DispatchMiddlewareFactory::class,
                    NoRouteMiddleware::class => NoRouteMiddlewareFactory::class,
                    RouterMiddleware::class => RouterMiddlewareFactory::class,

                    ThrottleStrategyMiddleware::class => ThrottleStrategyMiddlewareFactory::class,

                    AdaptiveThrottleStrategy::class => AdaptiveThrottleStrategyFactory::class,
                    PolicyThrottleStrategy::class => PolicyThrottleStrategyFactory::class,
                ],
            ],
            MiddlewarePipeline::class => [
                'handlers' => [
                    new HandlerSettings(HandlerSettings::PRIO_CORS, CorsMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_CATCH, CatchExceptionMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_INPUT_PREPARE, IpMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_INPUT_PREPARE, TrimMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_ANALYTICS, AnalyticsMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_AUTHENTICATION, AuthenticationMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_ROUTER, RouterMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_NO_ROUTE, NoRouteMiddleware::class),

                    new HandlerSettings(HandlerSettings::PRIO_THROTTLE, $this->useThrottleMiddleware),

                    new HandlerSettings(HandlerSettings::PRIO_INPUT_DECODE, JsonMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_LOCALE, LocaleMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_VALIDATION, ValidationMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_AUTHORIZATION, AuthorizationMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_CONDITION, ConditionMiddleware::class),
                    new HandlerSettings(HandlerSettings::PRIO_DISPATCH, DispatchMiddleware::class),
                ],
            ],
        ];
    }
}
