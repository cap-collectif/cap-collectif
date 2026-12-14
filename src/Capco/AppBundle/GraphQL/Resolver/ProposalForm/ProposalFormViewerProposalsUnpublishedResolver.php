<?php

namespace Capco\AppBundle\GraphQL\Resolver\ProposalForm;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

class ProposalFormViewerProposalsUnpublishedResolver implements QueryInterface
{
    use ResolverTrait;

    public function __construct(
        private ProposalRepository $proposalRepo,
        private readonly ConnectionBuilderInterface $builder
    ) {}

    public function __invoke(ProposalForm $form, Arg $args, ?User $viewer): ConnectionInterface
    {
        $proposals = [];
        if ($viewer instanceof User) {
            $proposals = $this->proposalRepo->getUnpublishedByFormAndAuthor(form: $form, author: $viewer);
        } elseif ($args->offsetGet(offset: 'emailToken')) {
            $proposal = $this->proposalRepo->getUnpublishedByFormAndEmailToken(form: $form, emailToken: $args->offsetGet(offset: 'emailToken'));
            $proposals = $proposal ? [$proposal] : [];
        } elseif ($args->offsetGet(offset: 'participantToken')) {
            $proposals = $this->proposalRepo->getUnpublishedByFormAndParticipantToken(form: $form, participantToken: $args->offsetGet(offset: 'participantToken'));
        }

        $connection = $this->builder->connectionFromArray(array: $proposals, args: $args);
        $connection->setTotalCount(totalCount: \count(value: $proposals));

        return $connection;
    }
}
