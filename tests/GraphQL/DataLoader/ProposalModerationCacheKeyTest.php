<?php

namespace Capco\Tests\GraphQL\DataLoader;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\GraphQL\DataLoader\Project\ProjectProposalsDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies moderation caches do not reuse privileged results after a role change.
 */
class ProposalModerationCacheKeyTest extends TestCase
{
    /**
     * @dataProvider loaders
     *
     * @param class-string $loaderClass
     */
    public function testRoleChangeSeparatesCacheEntries(string $loaderClass, string $entityKey, object $entity): void
    {
        $viewer = (new User())->setId(id: 'viewer')->setRoles(roles: ['ROLE_ADMIN']);
        $loader = (new \ReflectionClass(objectOrClass: $loaderClass))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($loaderClass, 'serializeKey');
        $method->setAccessible(accessible: true);
        $key = [$entityKey => $entity, 'args' => new Argument(rawArguments: []), 'viewer' => $viewer];

        $adminKey = $method->invoke($loader, $key);
        $viewer->setRoles(roles: ['ROLE_USER']);
        $userKey = $method->invoke($loader, $key);

        self::assertNotEquals($adminKey, $userKey);
    }

    /** @return iterable<string, array{class-string, string, object}> */
    public static function loaders(): iterable
    {
        yield 'project proposals' => [ProjectProposalsDataLoader::class, 'project', (new Project())->setId(id: 'project')];

        yield 'form proposals' => [ProposalFormProposalsDataLoader::class, 'form', (new ProposalForm())->setId(id: 'form')];
    }
}
