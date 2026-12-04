<?php

declare(strict_types=1);

namespace LesHttpTest\Middleware\AccessControl\Throttle\Parameter\Builder;

use Time\Duration;
use LesHttp\Middleware\AccessControl\Throttle\Parameter\By;
use LesHttp\Middleware\AccessControl\Throttle\Parameter\Limit;
use LesHttp\Middleware\AccessControl\Throttle\Parameter\Builder\LimitsBuilder;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(LimitsBuilder::class)]
class LimitsBuilderTest extends TestCase
{
    public function testBuild(): void
    {
        $builder = new LimitsBuilder(
            Duration::fromSeconds(60),
            30,
        );

        $builder = $builder
            ->withAddedMultiple(3, 2)
            ->withAddedMultiple(10, 5);

        $limits = iterator_to_array($builder->build(), false);

        self::assertEquals(
            [
                new Limit(60, 30),
                new Limit(60 * 3, 30 * 2),
                new Limit(60 * 10, 30 * 5),
            ],
            $limits,
        );
    }

    public function testBuildWithBy(): void
    {
        $builder = new LimitsBuilder(
            Duration::fromSeconds(60),
            30,
        );

        $builder = $builder
            ->withBy(By::Guest);

        $limits = iterator_to_array($builder->build(), false);

        self::assertEquals(
            [
                new Limit(60, 30, by: By::Guest),
            ],
            $limits,
        );
    }
}
