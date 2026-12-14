<?php

namespace Capco\Tests\GraphQL\Resolver\Requirement;

use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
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
final class ViewerMeetsTheRequirementResolverTest extends IdentityWebTestCase
{
    /** @dataProvider profileValues */
    public function testRequirementsAreMetOnlyWithAProfileValue(string $type, string $setter, ?string $value, bool $met): void
    {
        $viewer = $this->account();
        $viewer->{$setter}('DATE_OF_BIRTH' === $type && null !== $value ? new \DateTime(datetime: $value) : $value);
        $this->em->flush();
        $requirement = $this->requirement(type: $type);
        $this->login(email: $viewer->getEmail());
        $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { ... on Requirement { viewerMeetsTheRequirement } } }', variables: ['id' => GlobalId::toGlobalId(type: 'Requirement', id: $requirement->getId())]);
        self::assertSame($met, $result['node']['viewerMeetsTheRequirement']);
    }

    /** @return iterable<string, array{string, string, ?string, bool}> */
    public static function profileValues(): iterable
    {
        yield 'filled firstname' => ['FIRSTNAME', 'setFirstname', 'John', true];

        yield 'missing firstname' => ['FIRSTNAME', 'setFirstname', null, false];

        yield 'filled birth date' => ['DATE_OF_BIRTH', 'setDateOfBirth', '2000-01-01', true];

        yield 'missing birth date' => ['DATE_OF_BIRTH', 'setDateOfBirth', null, false];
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
