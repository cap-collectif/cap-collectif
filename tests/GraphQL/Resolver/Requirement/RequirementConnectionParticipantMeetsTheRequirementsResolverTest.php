<?php

namespace Capco\Tests\GraphQL\Resolver\Requirement;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\GraphQL\Resolver\Requirement\RequirementConnectionParticipantMeetsTheRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\RequirementViewerValueResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerMeetsTheRequirementResolver;
use Capco\AppBundle\Repository\ParticipantRequirementRepository;
use Capco\AppBundle\Repository\UserRequirementRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks participant eligibility with real requirements and iterable connection edges.
 */
class RequirementConnectionParticipantMeetsTheRequirementsResolverTest extends TestCase
{
    public function testChecksEveryRequirementWhenEdgesAreIterable(): void
    {
        $participant = (new Participant())->setFirstname(firstname: 'Alex');
        $helper = $this->createStub(ParticipantHelper::class);
        $helper->method('getParticipantByToken')->willReturn($participant);
        $resolver = new RequirementConnectionParticipantMeetsTheRequirementsResolver(
            viewerMeetsTheRequirementResolver: new ViewerMeetsTheRequirementResolver(resolver: new RequirementViewerValueResolver(
                userRequirementsRepo: $this->createStub(UserRequirementRepository::class),
                participantRequirementRepo: $this->createStub(ParticipantRequirementRepository::class)
            )),
            participantHelper: $helper
        );
        $connection = new Connection();
        $connection->setEdges(edges: new \ArrayIterator(array: [
            new Edge(node: (new Requirement())->setType(type: Requirement::FIRSTNAME)),
            new Edge(node: (new Requirement())->setType(type: Requirement::LASTNAME)),
        ]));
        $args = new Argument(rawArguments: ['token' => 'participant-token']);

        self::assertFalse($resolver(connection: $connection, args: $args));

        $participant->setLastname(lastname: 'Example');

        self::assertTrue($resolver(connection: $connection, args: $args));
    }
}
