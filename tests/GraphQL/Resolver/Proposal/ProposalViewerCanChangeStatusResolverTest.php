<?php

declare(strict_types=1);

namespace Capco\Tests\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalViewerCanChangeStatusResolver;
use Capco\AppBundle\Security\ProposalVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/** @internal */
class ProposalViewerCanChangeStatusResolverTest extends TestCase
{
    /** @dataProvider permissions */
    public function testReturnsStatusPermission(bool $allowed): void
    {
        $proposal = new Proposal();
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects(self::once())
            ->method('isGranted')
            ->with(ProposalVoter::CHANGE_STATUS, $proposal)
            ->willReturn($allowed)
        ;

        self::assertSame($allowed, (new ProposalViewerCanChangeStatusResolver(authorizationChecker: $authorizationChecker))(proposal: $proposal));
    }

    /** @return iterable<string, array{bool}> */
    public static function permissions(): iterable
    {
        yield 'allowed' => [true];

        yield 'denied' => [false];
    }
}
