<?php

namespace Capco\Tests\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\GraphQL\Resolver\Query\QueryHomepageVocalContributionResolver;
use Capco\AppBundle\Repository\VocalContributionRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class QueryHomepageVocalContributionResolverTest extends TestCase
{
    public function testOnlyTheContributorCanResumeTheirVoiceMessage(): void
    {
        $id = GlobalId::toGlobalId(type: 'VocalContribution', id: 'voice-id');
        $contribution = new VocalContribution();
        $owner = new User();
        $participant = new Participant();
        $repository = $this->createMock(VocalContributionRepository::class);
        $repository->method('find')->with('voice-id')->willReturn($contribution);
        $participants = $this->createMock(ParticipantHelper::class);
        $participants->method('getParticipantByToken')->willReturnMap([
            ['owner-token', $participant],
            ['other-token', new Participant()],
        ]);
        $resolver = new QueryHomepageVocalContributionResolver(repository: $repository, participantHelper: $participants);

        $contribution->setUser(user: $owner);
        self::assertSame($contribution, $resolver(id: $id, participantToken: null, viewer: $owner));
        self::assertNull($resolver(id: $id, participantToken: null, viewer: new User()));
        self::assertNull($resolver(id: $id, participantToken: 'owner-token', viewer: null));

        $contribution->setParticipant(participant: $participant);
        self::assertSame($contribution, $resolver(id: $id, participantToken: 'owner-token', viewer: null));
        self::assertNull($resolver(id: $id, participantToken: 'other-token', viewer: null));
        self::assertNull($resolver(id: $id, participantToken: null, viewer: null));
        self::assertNull($resolver(id: $id, participantToken: 'owner-token', viewer: $owner));
        self::assertNull($resolver(id: GlobalId::toGlobalId(type: 'Proposal', id: 'voice-id'), participantToken: 'owner-token', viewer: null));
    }
}
