<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalAccessResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class DeleteProposalMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RedisStorageHelper $redisHelper,
        private readonly Publisher $publisher,
        private readonly Indexer $indexer,
        private readonly ProposalFormProposalsDataLoader $dataloader,
        private readonly ProposalAccessResolver $proposalAccessResolver,
        private readonly GlobalIdResolver $globalIdResolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $arguments, ?User $user = null): array
    {
        $this->formatInput(input: $arguments);

        $proposalId = $arguments->offsetGet(offset: 'proposalId');
        $participantToken = $arguments->offsetGet(offset: 'participantToken');
        $emailToken = $arguments->offsetGet(offset: 'emailToken');
        $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user, context: new \ArrayObject(array: ['disable_acl' => true]));
        if (!$proposal instanceof Proposal) {
            throw new UserError(message: sprintf('Unknown proposal with id "%s"', $proposalId));
        }

        ['canDelete' => $canDelete] = $this->proposalAccessResolver->__invoke(proposal: $proposal, args: new Argument(rawArguments: [
            'asAdmin' => $arguments['asAdmin'] ?? false,
            'participantToken' => $participantToken,
            'emailToken' => $emailToken,
        ]), viewer: $user);

        if (!$canDelete) {
            throw new UserError(message: "Can't delete proposal");
        }

        $author = $proposal->getAuthor();
        $this->em->remove($proposal); // softdeleted
        $this->em->flush();

        if ($author instanceof User) {
            $this->redisHelper->recomputeUserCounters(user: $author);
        }

        if (!$proposal->isWaitingForPriorModeration()) {
            $this->publish(proposal: $proposal);
        }

        // Synchronous indexation
        $this->indexer->remove(entityFQN: $proposal::class, identifier: $proposal->getId());
        $this->indexer->finishBulk();

        $proposalForm = $proposal->getProposalForm();
        $this->dataloader->invalidate(form: $proposalForm);

        return ['proposal' => $proposal, 'viewer' => $user, 'step' => $proposalForm->getStep()];
    }

    private function publish(Proposal $proposal): void
    {
        $message = [
            'proposalId' => $proposal->getId(),
            'supervisorId' => null,
            'decisionMakerId' => null,
        ];
        if ($proposal->getSupervisor()) {
            $message['supervisorId'] = $proposal->getSupervisor()->getId();
        }
        if ($proposal->getDecisionMaker()) {
            $message['decisionMakerId'] = $proposal->getDecisionMaker()->getId();
        }

        $this->publisher->publish(messageType: 'proposal.delete', message: new Message(body: json_encode(value: $message)));
    }
}
