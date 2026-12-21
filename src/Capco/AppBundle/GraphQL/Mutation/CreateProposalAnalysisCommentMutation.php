<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\ProposalAnalysisComment;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\ProposalAnalysisCommentVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class CreateProposalAnalysisCommentMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly Publisher $publisher
    ) {}

    /**
     * @return array<string, ProposalAnalysisComment>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $proposalAnalysisId = $input->offsetGet(offset: 'proposalAnalysisId');
        $body = $input->offsetGet(offset: 'body');

        $proposalAnalysis = $this->getProposalAnalysis(proposalAnalysisId: $proposalAnalysisId, viewer: $viewer);

        $proposalAnalysisComment = new ProposalAnalysisComment();
        $proposalAnalysisComment->setBody(body: $body);
        $proposalAnalysisComment->setProposalAnalysis(proposalAnalysis: $proposalAnalysis);
        $proposalAnalysisComment->setAuthor(author: $viewer);

        $this->em->persist($proposalAnalysisComment);
        $this->em->flush();

        $this->sendNotificationEmail(proposalAnalysisComment: $proposalAnalysisComment, viewer: $viewer);

        return ['comment' => $proposalAnalysisComment];
    }

    public function isGranted(string $proposalAnalysisId, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        $proposalAnalysisComment = new ProposalAnalysisComment();
        $proposalAnalysis = $this->getProposalAnalysis(proposalAnalysisId: $proposalAnalysisId, viewer: $viewer);
        $proposalAnalysisComment->setProposalAnalysis(proposalAnalysis: $proposalAnalysis);

        return $this->authorizationChecker->isGranted(
            ProposalAnalysisCommentVoter::CREATE,
            $proposalAnalysisComment
        );
    }

    private function getProposalAnalysis(string $proposalAnalysisId, User $viewer)
    {
        $proposalAnalysis = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalAnalysisId, userOrAnon: $viewer);

        if (!$proposalAnalysis) {
            throw new UserError(message: "ProposalAnalysis with id {$proposalAnalysisId} was not found.");
        }

        return $proposalAnalysis;
    }

    private function sendNotificationEmail(
        ProposalAnalysisComment $proposalAnalysisComment,
        User $viewer
    ): void {
        $proposalAnalysis = $proposalAnalysisComment->getProposalAnalysis();
        $emailsRecipients = [];

        foreach ($proposalAnalysis->getConcernedUsers()->toArray() as $user) {
            if ($user !== $viewer) {
                $emailsRecipients[] = $user->getEmail();
            }
        }

        $this->publisher->publish(
            messageType: 'comment.proposal_analysis_create',
            message: new Message(
                body: json_encode(value: [
                    'commentId' => $proposalAnalysisComment->getId(),
                    'emailsRecipients' => $emailsRecipients,
                ])
            )
        );
    }
}
