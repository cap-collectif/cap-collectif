<?php

namespace Capco\Tests\GraphQL\Resolver\Requirement;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ParticipantRequirement;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\UserRequirement;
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
final class RequirementViewerValueResolverTest extends IdentityWebTestCase
{
    /** @dataProvider scalarRequirementValues */
    public function testTheViewerSeesTheirOwnProfileValue(string $type, string $setter, string $fragment, ?string $value, ?string $expected): void
    {
        $viewer = $this->account();
        $viewer->{$setter}('DATE_OF_BIRTH' === $type && null !== $value ? new \DateTime(datetime: $value) : $value);
        $this->em->flush();
        $requirement = $this->requirement(type: $type);
        $this->login(email: $viewer->getEmail());
        $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { ... on ' . $fragment . ' } }', variables: ['id' => GlobalId::toGlobalId(type: 'Requirement', id: $requirement->getId())]);
        self::assertArrayHasKey('profileValue', $result['node']);
        self::assertSame($expected, $result['node']['profileValue']);
    }

    /** @return iterable<string, array{string, string, string, ?string, ?string}> */
    public static function scalarRequirementValues(): iterable
    {
        yield 'firstname' => ['FIRSTNAME', 'setFirstname', 'FirstnameRequirement { profileValue: viewerValue }', 'John', 'John'];

        yield 'missing firstname' => ['FIRSTNAME', 'setFirstname', 'FirstnameRequirement { profileValue: viewerValue }', null, null];

        yield 'lastname' => ['LASTNAME', 'setLastname', 'LastnameRequirement { profileValue: viewerValue }', 'Doe', 'Doe'];

        yield 'missing lastname' => ['LASTNAME', 'setLastname', 'LastnameRequirement { profileValue: viewerValue }', null, null];

        yield 'phone' => ['PHONE', 'setPhone', 'PhoneRequirement { profileValue: viewerValue }', '+33628353289', '+33628353289'];

        yield 'missing phone' => ['PHONE', 'setPhone', 'PhoneRequirement { profileValue: viewerValue }', null, null];

        yield 'birth date' => ['DATE_OF_BIRTH', 'setDateOfBirth', 'DateOfBirthRequirement { profileValue: viewerDateOfBirth }', '2000-01-01 00:00:00', '2000-01-01 00:00:00'];

        yield 'missing birth date' => ['DATE_OF_BIRTH', 'setDateOfBirth', 'DateOfBirthRequirement { profileValue: viewerDateOfBirth }', null, null];
    }

    /** @dataProvider checkboxValues */
    public function testCheckboxConsentBelongsToTheViewerAndRequestedRequirement(?bool $value, bool $expected): void
    {
        $viewer = $this->account();
        $other = $this->account();
        $requirement = $this->requirement(type: 'CHECKBOX');
        $otherRequirement = $this->requirement(type: 'CHECKBOX');
        $this->em->persist(new UserRequirement(user: $other, requirement: $requirement, value: true));
        $this->em->persist(new UserRequirement(user: $viewer, requirement: $otherRequirement, value: true));
        if (null !== $value) {
            $this->em->persist(new UserRequirement(user: $viewer, requirement: $requirement, value: $value));
        }
        $this->em->flush();
        $this->login(email: $viewer->getEmail());
        $this->em->clear();
        $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { ... on Requirement { viewerMeetsTheRequirement } } }', variables: ['id' => GlobalId::toGlobalId(type: 'Requirement', id: $requirement->getId())]);
        self::assertSame($expected, $result['node']['viewerMeetsTheRequirement']);
    }

    /** @return iterable<string, array{?bool, bool}> */
    public static function checkboxValues(): iterable
    {
        yield 'viewer accepted this requirement' => [true, true];

        yield 'viewer explicitly declined this requirement' => [false, false];

        yield 'only another user or another requirement accepted' => [null, false];
    }

    public function testTheParticipantBirthDateIsNullWithoutAToken(): void
    {
        $requirement = $this->requirement(type: 'DATE_OF_BIRTH');
        $this->login(email: $this->account()->getEmail());

        $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { ... on DateOfBirthRequirement { participantDateOfBirth } } }', variables: [
            'id' => GlobalId::toGlobalId(type: 'Requirement', id: $requirement->getId()),
        ]);

        self::assertSame(['participantDateOfBirth' => null], $result['node']);
    }

    public function testAcknowledgementsAreIsolatedForEachIdentityAndRequirement(): void
    {
        $viewer = $this->account();
        $token = bin2hex(string: random_bytes(length: 16));
        $participant = (new Participant())->setToken(token: $token);
        $first = $this->requirement(type: 'CHECKBOX')->setOptional(optional: true);
        $second = $this->requirement(type: 'CHECKBOX')->setOptional(optional: true);
        $this->em->persist($participant);
        $this->em->persist(new UserRequirement(user: $viewer, requirement: $first, value: false));
        $this->em->persist(new ParticipantRequirement(participant: $participant, requirement: $second, value: false));
        $this->em->flush();
        $this->login(email: $viewer->getEmail());

        $result = $this->graphql(query: <<<'GRAPHQL'
            query ($first: ID!, $second: ID!, $token: String!) {
              first: node(id: $first) { ... on Requirement { viewerHasAnswered participantHasAnswered(token: $token) } }
              second: node(id: $second) { ... on Requirement { viewerHasAnswered participantHasAnswered(token: $token) } }
            }
            GRAPHQL, variables: [
            'first' => GlobalId::toGlobalId(type: 'Requirement', id: $first->getId()),
            'second' => GlobalId::toGlobalId(type: 'Requirement', id: $second->getId()),
            'token' => $token,
        ]);

        self::assertSame(['viewerHasAnswered' => true, 'participantHasAnswered' => false], $result['first']);
        self::assertSame(['viewerHasAnswered' => false, 'participantHasAnswered' => true], $result['second']);
    }

    private function requirement(string $type): Requirement
    {
        $step = $this->em->getRepository(CollectStep::class)->findOneBy(criteria: []);
        self::assertNotNull($step);
        $requirement = (new Requirement())->setStep(step: $step)->setType(type: $type)->setPosition(position: 100);
        $this->em->persist($requirement);
        $this->em->flush();

        return $requirement;
    }
}
