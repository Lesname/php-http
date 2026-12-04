<?php

declare(strict_types=1);

namespace LesHttp\Middleware\AccessControl\Throttle\Parameter\Builder;

use Time\Duration;
use LesHttp\Middleware\AccessControl\Throttle\Parameter\By;
use LesHttp\Middleware\AccessControl\Throttle\Parameter\Limit;

/**
 * @deprecated
 */
final class LimitsBuilder
{
    private readonly ?string $action = null;

    private readonly ?By $by = null;

    /** @var array<array{duration: int, points: int}> */
    private readonly array $multiples = [];

    public function __construct(
        private readonly Duration $startDuration,
        private readonly int $startPoints,
    ) {}

    public static function normal(): self
    {
        return new self(Duration::fromSeconds(60), 240);
    }

    public static function strict(): self
    {
        return new self(Duration::fromSeconds(60), 45);
    }

    /**
     * @deprecated use throttle limits on a route it self
     */
    public function withAction(?string $action): self
    {
        return clone ($this, ['action' => $action]);
    }

    public function withBy(?By $by): self
    {
        return clone ($this, ['by' => $by]);
    }

    public function withAddedMultiple(int $duration, int $points): self
    {
        $multiples = $this->multiples;
        $multiples[] = [
            'duration' => $duration,
            'points' => $points,
        ];

        return clone ($this, ['multiples' => $multiples]);
    }

    /**
     * @return iterable<Limit>
     */
    public function build(): iterable
    {
        yield new Limit($this->startDuration->seconds, $this->startPoints, $this->action, $this->by);

        foreach ($this->multiples as $multiple) {
            yield new Limit(
                $this->startDuration->seconds * $multiple['duration'],
                $this->startPoints * $multiple['points'],
                $this->action,
                $this->by,
            );
        }
    }
}
