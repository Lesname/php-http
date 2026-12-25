<?php

declare(strict_types=1);

namespace LesHttp\Handler;

use NoDiscard;
use SplPriorityQueue;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Container\NotFoundExceptionInterface;
use LesHttp\Handler\Parameter\HandlerSettings;
use Psr\Container\ContainerExceptionInterface;
use LesHttp\Handler\Exception\HandlerSettingsExpected;

final class MiddlewarePipelineFactory
{
    #[NoDiscard]
    public function __invoke(ContainerInterface $container): MiddlewarePipeline
    {
        $config = $container->get('config');

        assert(is_array($config));
        assert(is_array($config[MiddlewarePipeline::class]));

        $settings = $config[MiddlewarePipeline::class];

        if (array_is_list($settings)) {
            trigger_error('Move to handlers config', E_USER_DEPRECATED);

            $handlers = $this->getHandlers($container, $settings);
        } else {
            assert(is_array($settings['handlers']));
            $handlers = $this->getHandlers($container, $settings['handlers']);
        }

        return new MiddlewarePipeline($handlers);
    }

    /**
     * @param array<mixed> $handlersSettings
     *
     * @return array<MiddlewareInterface>
     *
     * @throws HandlerSettingsExpected
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[NoDiscard]
    private function getHandlers(ContainerInterface $container, array $handlersSettings): array
    {
        $handlers = new SplPriorityQueue();

        foreach ($handlersSettings as $handlerSettings) {
            if (is_string($handlerSettings)) {
                trigger_error('Move to HandlerSettings', E_USER_DEPRECATED);

                $handler = $container->get($handlerSettings);
                assert($handler instanceof MiddlewareInterface);

                $handlers->insert($handler, 0);

                continue;
            }

            if (!$handlerSettings instanceof HandlerSettings) {
                throw new HandlerSettingsExpected($handlerSettings);
            }

            $handler = $container->get($handlerSettings->handler);
            assert($handler instanceof MiddlewareInterface);

            $handlers->insert($handler, $handlerSettings->priority);
        }

        // @phpstan-ignore-next-line
        return iterator_to_array($handlers, false);
    }
}
