<?php

declare(strict_types=1);

namespace Capco\Tests\GraphQL\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class ProposalNotationTest extends IdentityWebTestCase
{
    private const NOTATION = <<<'GRAPHQL'
        mutation UpdateNotation($input: ChangeProposalNotationInput!) {
            changeProposalNotation(input: $input) { proposal { id } }
        }
        GRAPHQL;

    private const CONTENT = <<<'GRAPHQL'
        mutation UpdateContent($input: ChangeProposalContentInput!) {
            changeProposalContent(input: $input) { proposal { id viewerCanChangeNotation } }
        }
        GRAPHQL;

    public function testAssignedAnalystCanAnalyseWithoutChangingNotation(): void
    {
        $analyst = $this->em->find(className: User::class, id: 'userAgui');
        self::assertInstanceOf(User::class, $analyst);
        $this->browser->loginUser(user: $analyst, firewallContext: 'main');

        $data = $this->graphql(query: <<<'GRAPHQL'
            query AnalystPermissions($id: ID!) {
                node(id: $id) {
                    ... on Proposal { viewerCanAnalyse viewerCanChangeNotation }
                }
            }
            GRAPHQL, variables: ['id' => GlobalId::toGlobalId(type: 'Proposal', id: 'proposalIdf6')]);

        self::assertTrue($data['node']['viewerCanAnalyse']);
        self::assertFalse($data['node']['viewerCanChangeNotation']);
    }

    public function testAuthorCanEditContentWhilePreservingNotation(): void
    {
        $proposal = $this->prepareProposal();
        $proposal->setEstimation(estimation: 42.75);
        $this->em->flush();
        $this->browser->loginUser(user: $proposal->getAuthor(), firewallContext: 'main');

        $data = $this->graphql(query: self::CONTENT, variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
            'responses' => [['question' => GlobalId::toGlobalId(type: 'Question', id: '11'), 'medias' => ['media1']]],
            'title' => 'Updated by author',
        ]]);

        self::assertFalse($data['changeProposalContent']['proposal']['viewerCanChangeNotation']);
        self::assertSame('Updated by author', $this->assertNotation(estimation: 42.75, supporters: ['user504'])->getTitle());
    }

    public function testAdministratorCanSaveContentAndNotationTogether(): void
    {
        $proposal = $this->prepareProposal();
        $this->loginAdministrator();

        $data = $this->graphql(query: self::CONTENT, variables: ['input' => [
            'id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
            'responses' => [['question' => GlobalId::toGlobalId(type: 'Question', id: '11'), 'medias' => ['media1']]],
            'title' => 'Updated by administrator',
            'estimation' => 125.75,
            'likers' => [GlobalId::toGlobalId(type: 'User', id: 'user1')],
        ]]);

        self::assertTrue($data['changeProposalContent']['proposal']['viewerCanChangeNotation']);
        self::assertSame('Updated by administrator', $this->assertNotation(estimation: 125.75, supporters: ['user1'])->getTitle());
    }

    public function testInvalidEstimateLeavesNotationUnchanged(): void
    {
        $proposal = $this->prepareProposal();
        $this->loginAdministrator();

        $response = $this->graphResponse(query: self::NOTATION, variables: ['input' => [
            'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
            'estimation' => -1,
            'likers' => [],
        ]]);

        self::assertSame('The proposal estimation must be zero or greater.', $response['errors'][0]['message']);
        $this->assertNotation(estimation: 42.0, supporters: ['user504']);
    }

    public function testPartialNotationPreservesOmittedFieldsAndAllowsExplicitClearing(): void
    {
        $proposal = $this->prepareProposal();
        $this->loginAdministrator();
        $id = GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId());

        $this->graphql(query: self::NOTATION, variables: ['input' => ['proposalId' => $id, 'estimation' => 0]]);
        $this->assertNotation(estimation: 0.0, supporters: ['user504']);

        $this->graphql(query: self::NOTATION, variables: ['input' => ['proposalId' => $id, 'likers' => []]]);
        $this->assertNotation(estimation: 0.0, supporters: []);

        $this->graphql(query: self::NOTATION, variables: ['input' => ['proposalId' => $id, 'estimation' => null]]);
        $this->assertNotation(estimation: null, supporters: []);
    }

    private function prepareProposal(): Proposal
    {
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal2');
        self::assertInstanceOf(Proposal::class, $proposal);
        $proposal->setEstimation(estimation: 42.0);
        $proposal->getStep()->setPreventProposalEdit(preventProposalEdit: false);
        $this->em->flush();

        return $proposal;
    }

    private function loginAdministrator(): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $this->em->flush();
        $this->browser->loginUser(user: $admin, firewallContext: 'main');
    }

    /** @param list<string> $supporters */
    private function assertNotation(?float $estimation, array $supporters): Proposal
    {
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal2');
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertSame($estimation, $proposal->getEstimation());
        $ids = [];
        foreach ($proposal->getLikers() as $liker) {
            $ids[] = $liker->getId();
        }
        self::assertSame($supporters, $ids);

        return $proposal;
    }
}
