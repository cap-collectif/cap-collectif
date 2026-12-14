<?php

namespace Capco\Tests\GraphQL\Resolver\EventParticipant;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventRegistration;
use Capco\Tests\IdentityWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class IsViewerParticipatingAtEventResolverTest extends IdentityWebTestCase
{
    /** @dataProvider registrationStates */
    public function testOnlyTheRegisteredViewerIsParticipating(bool $registered): void
    {
        $viewer = $this->account();
        $other = $this->account();
        $event = $this->em->getRepository(Event::class)->findOneBy(criteria: []);
        self::assertNotNull($event);
        $registration = (new EventRegistration())->setEvent(event: $event)->setUser(user: $registered ? $viewer : $other);
        $this->em->persist($registration);
        $this->em->flush();
        $id = GlobalId::toGlobalId(type: 'Event', id: $event->getId());
        $this->login(email: $viewer->getEmail());
        $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { ... on Event { isViewerParticipatingAtEvent } } }', variables: ['id' => $id]);
        self::assertSame($registered, $result['node']['isViewerParticipatingAtEvent']);
    }

    /** @return iterable<string, array{bool}> */
    public static function registrationStates(): iterable
    {
        yield 'registered viewer' => [true];

        yield 'only another account is registered' => [false];
    }
}
