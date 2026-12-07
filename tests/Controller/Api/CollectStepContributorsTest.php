<?php

declare(strict_types=1);

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks contributor lists and counts over GraphQL with a transactional proposal status change.
 */
final class CollectStepContributorsTest extends IdentityWebTestCase
{
    public function testTheAuthorIsCountedOnlyAfterMeetingTheProposalRequirements(): void
    {
        $admin = $this->em->find(User::class, 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser($admin, 'main');

        $query = <<<'GRAPHQL'
            query ($project: ID!, $step: ID!) {
                node(id: $project) {
                    ... on Project {
                        projectCount: contributors(first: 0) { totalCount }
                        projectContributors: contributors(first: 10) {
                            totalCount
                            edges { node { id } }
                        }
                        stepCount: contributors(step: $step, first: 0) { totalCount }
                        stepContributors: contributors(step: $step, first: 10) {
                            totalCount
                            edges { node { id } }
                        }
                    }
                }
            }
            GRAPHQL;
        $variables = [
            'project' => GlobalId::toGlobalId('Project', 'projectWithPhoneVerifiedRequirement'),
            'step' => GlobalId::toGlobalId('CollectStep', 'collectSPhoneVerifRequire'),
        ];
        $author = ['node' => ['id' => GlobalId::toGlobalId('User', 'user5')]];
        $proposal = ['id' => 'proposalPhoneVerifiedRequirement'];
        $connection = $this->em->getConnection();

        $connection->update('proposal', ['completion_status' => ContributionCompletionStatus::COMPLETED], $proposal);

        self::assertSame([
            'projectCount' => ['totalCount' => 1],
            'projectContributors' => ['totalCount' => 1, 'edges' => [$author]],
            'stepCount' => ['totalCount' => 1],
            'stepContributors' => ['totalCount' => 1, 'edges' => [$author]],
        ], $this->graphql($query, $variables)['node']);

        $connection->update('proposal', ['completion_status' => ContributionCompletionStatus::MISSING_REQUIREMENTS], $proposal);

        self::assertSame([
            'projectCount' => ['totalCount' => 0],
            'projectContributors' => ['totalCount' => 0, 'edges' => []],
            'stepCount' => ['totalCount' => 0],
            'stepContributors' => ['totalCount' => 0, 'edges' => []],
        ], $this->graphql($query, $variables)['node']);
    }
}
