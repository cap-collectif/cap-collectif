<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\OpinionVersionVote;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Requirement\StepRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\AppBundle\Repository\OpinionVersionVoteRepository;
use Capco\AppBundle\Repository\OpinionVoteRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AddOpinionVoteMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
        private OpinionRepository $opinionRepo,
        private OpinionVoteRepository $opinionVoteRepo,
        private OpinionVersionRepository $versionRepo,
        private OpinionVersionVoteRepository $versionVoteRepo,
        private StepRequirementsResolver $stepRequirementsResolver
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $contributionId = GlobalId::fromGlobalId(globalId: $input->offsetGet(offset: 'opinionId'))['id'];
        $opinion = $this->opinionRepo->find(id: $contributionId);
        $version = $this->versionRepo->find(id: $contributionId);

        if (!$opinion && !$version) {
            throw new UserError(message: 'Unknown opinion/version with id: ' . $contributionId);
        }

        $contribution = $opinion ?? $version;
        $step = $contribution->getStep();

        if (!$step->canContribute($viewer)) {
            throw new UserError(message: 'This step is no longer contributable.');
        }

        if (!$contribution->canContribute($viewer)) {
            throw new UserError(message: 'Uncontribuable opinion.');
        }

        if (!$this->stepRequirementsResolver->viewerMeetsTheRequirementsResolver(user: $viewer, step: $step)) {
            throw new UserError(message: 'You dont meets all the requirements.');
        }

        $voteValue = $input->offsetGet(offset: 'value');
        $previousVote = null;

        if ($contribution instanceof Opinion) {
            $previousVote = $this->opinionVoteRepo->findOneBy(criteria: [
                'user' => $viewer,
                'opinion' => $contribution,
            ]);
        }
        if ($contribution instanceof OpinionVersion) {
            $previousVote = $this->versionVoteRepo->findOneBy(criteria: [
                'user' => $viewer,
                'opinionVersion' => $contribution,
            ]);
        }

        $previousVoteId = null;
        if ($previousVote) {
            $typeName = $contribution instanceof Opinion ? 'OpinionVote' : 'VersionVote';
            $previousVoteId = GlobalId::toGlobalId(type: $typeName, id: $previousVote->getId());
            $this->em->remove($previousVote);
            $this->em->flush();
        }

        $vote = null;
        if ($contribution instanceof Opinion) {
            $vote = (new OpinionVote())->setOpinion(opinion: $contribution);
        }
        if ($contribution instanceof OpinionVersion) {
            $vote = (new OpinionVersionVote())->setOpinionVersion(version: $contribution);
        }

        $vote->setUser(author: $viewer)->setValue($voteValue);

        try {
            $this->em->persist($vote);
            $this->em->flush();
        } catch (DriverException $e) {
            // Updating opinion votes count failed
            throw new UserError(message: $e->getMessage());
        }

        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: 0), node: $vote);

        return [
            'vote' => $vote,
            'voteEdge' => $edge,
            'viewer' => $viewer,
            'previousVoteId' => $previousVoteId,
        ];
    }
}
