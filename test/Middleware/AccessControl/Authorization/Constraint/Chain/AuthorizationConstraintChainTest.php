<?php

declare(strict_types=1);

namespace LesHttpTest\Middleware\AccessControl\Authorization\Constraint\Chain;

use Psr\Http\Message\ServerRequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\Chain\ChainOperator;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\AuthorizationConstraint;
use LesHttp\Middleware\AccessControl\Authorization\Constraint\Chain\AuthorizationConstraintChain;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(AuthorizationConstraintChain::class)]
class AuthorizationConstraintChainTest extends TestCase
{
    #[DataProvider('getAllowed')]
    public function testIsAllowed(ChainOperator $operator, bool $firstResult, bool $secondResult): void
    {
        $request = $this->createMock(ServerRequestInterface::class);

        $first = $this->createMock(AuthorizationConstraint::class);
        $first
            ->expects(self::once())
            ->method('isAllowed')
            ->with($request)
            ->willReturn($firstResult);

        $second = $this->createMock(AuthorizationConstraint::class);
        $second
            ->expects(self::once())
            ->method('isAllowed')
            ->with($request)
            ->willReturn($secondResult);

        $chain = new AuthorizationConstraintChain(
            $operator,
            [$first, $second]
        );

        self::assertTrue($chain->isAllowed($request));
    }

    public static function getAllowed(): array
    {
        return [
            [ChainOperator::And, true, true],
            [ChainOperator::Or, false, true],
        ];
    }

    #[DataProvider('getNotAllowed')]
    public function testIsNotAllowed(ChainOperator $operator, bool $firstResult, bool $secondResult): void
    {
        $request = $this->createMock(ServerRequestInterface::class);

        $first = $this->createMock(AuthorizationConstraint::class);
        $first
            ->expects(self::once())
            ->method('isAllowed')
            ->with($request)
            ->willReturn($firstResult);

        $second = $this->createMock(AuthorizationConstraint::class);
        $second
            ->expects(self::once())
            ->method('isAllowed')
            ->with($request)
            ->willReturn($secondResult);

        $chain = new AuthorizationConstraintChain(
            $operator,
            [$first, $second]
        );

        self::assertFalse($chain->isAllowed($request));
    }

    public static function getNotAllowed(): array
    {
        return [
            [ChainOperator::And, true, false],
            [ChainOperator::Or, false, false],
        ];
    }
}
