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
final class ProposalAssessmentTest extends IdentityWebTestCase
{
    private const DRAFT = <<<'GRAPHQL'
        mutation SaveDraft($input: ChangeProposalAssessmentInput!) {
            changeProposalAssessment(input: $input) { errorCode }
        }
        GRAPHQL;

    private const CONFIRM = <<<'GRAPHQL'
        mutation Confirm($input: EvaluateProposalAssessmentInput!) {
            evaluateProposalAssessment(input: $input) { errorCode }
        }
        GRAPHQL;

    /**
     * @dataProvider negativeCostCases
     *
     * @param array<string, string> $extra
     */
    public function testNegativeCostPreservesDraft(string $query, string $mutation, array $extra): void
    {
        $input = $this->saveInitialDraft();
        $result = $this->graphql(query: $query, variables: ['input' => $input + $extra + [
            'estimatedCost' => -1,
            'officialResponse' => 'Invalid update',
        ]]);

        self::assertSame('INVALID_FORM', $result[$mutation]['errorCode']);
        $this->em->clear();
        $assessment = $this->em->find(className: Proposal::class, id: 'proposalIdf6')->getAssessment();
        self::assertSame('IN_PROGRESS', $assessment->getState());
        self::assertSame(35, $assessment->getEstimatedCost());
        self::assertNull($assessment->getOfficialResponse());
    }

    /** @return iterable<string, array{string, string, array<string, string>}> */
    public static function negativeCostCases(): iterable
    {
        yield 'draft' => [self::DRAFT, 'changeProposalAssessment', []];

        yield 'confirmation' => [self::CONFIRM, 'evaluateProposalAssessment', ['decision' => 'FAVOURABLE']];
    }

    public function testLateDraftPreservesConfirmedAssessment(): void
    {
        $input = $this->saveInitialDraft();
        $confirmed = $this->graphql(query: self::CONFIRM, variables: ['input' => $input + [
            'decision' => 'FAVOURABLE',
            'officialResponse' => 'Approved',
            'estimatedCost' => 43,
        ]]);
        self::assertNull($confirmed['evaluateProposalAssessment']['errorCode']);

        $late = $this->graphql(query: self::DRAFT, variables: ['input' => $input + ['estimatedCost' => 37]]);
        $this->em->clear();
        $assessment = $this->em->find(className: Proposal::class, id: 'proposalIdf6')->getAssessment();
        self::assertSame('FAVOURABLE', $assessment->getState());
        self::assertSame(43, $assessment->getEstimatedCost());
        self::assertSame('Approved', $assessment->getOfficialResponse());
        self::assertSame('INVALID_FORM', $late['changeProposalAssessment']['errorCode']);
    }

    /** @return array{proposalId: string} */
    private function saveInitialDraft(): array
    {
        $supervisor = $this->em->find(className: User::class, id: 'userSpyl');
        self::assertInstanceOf(User::class, $supervisor);
        $this->browser->loginUser(user: $supervisor, firewallContext: 'main');

        $input = ['proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: 'proposalIdf6')];
        $saved = $this->graphql(query: self::DRAFT, variables: ['input' => $input + ['estimatedCost' => 35]]);
        self::assertNull($saved['changeProposalAssessment']['errorCode']);

        return $input;
    }
}
