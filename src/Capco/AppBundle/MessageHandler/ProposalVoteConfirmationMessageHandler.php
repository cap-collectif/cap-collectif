<?php

declare(strict_types=1);

namespace Capco\AppBundle\MessageHandler;

use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalVoteConfirmationEmail;
use Capco\AppBundle\Message\ProposalVoteConfirmationMessage;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\Service\ProposalVoteCancellationToken;
use Capco\AppBundle\Service\ProposalVoteConfirmation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsMessageHandler(fromTransport: 'async', handles: ProposalVoteConfirmationMessage::class)]
class ProposalVoteConfirmationMessageHandler
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MailerService $mailer,
        private readonly UrlResolver $urls,
        private readonly UrlGeneratorInterface $router,
        private readonly ProposalVoteCancellationToken $tokens,
    ) {}

    public function __invoke(ProposalVoteConfirmationMessage $message): void
    {
        $vote = $this->em->find(className: AbstractVote::class, id: $message->voteId);
        if (!($vote instanceof ProposalCollectVote || $vote instanceof ProposalSelectionVote)) {
            return;
        }

        $voter = ProposalVoteConfirmation::getRecipient(vote: $vote);
        $proposal = $vote->getProposal();
        if (!$voter || !$proposal || $proposal->isTrashed()) {
            return;
        }

        $this->mailer->createAndSendMessage(
            type: ProposalVoteConfirmationEmail::class,
            element: $vote,
            params: [
                'proposalUrl' => $this->urls->getObjectUrl(object: $proposal, absolute: true),
                'cancellationUrl' => $this->router->generate(name: 'app_proposal_vote_cancel', parameters: [
                    'token' => $this->tokens->issue(vote: $vote, voter: $voter),
                ], referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
            ],
            recipient: $voter,
        );
    }
}
