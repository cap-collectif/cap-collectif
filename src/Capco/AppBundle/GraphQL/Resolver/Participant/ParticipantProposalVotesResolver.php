<?php

namespace Capco\AppBundle\GraphQL\Resolver\Participant;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\GraphQL\DataLoader\User\ViewerProposalVotesDataLoader;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ParticipantProposalVotesResolver implements QueryInterface
{
    public function __construct(
        private readonly ViewerProposalVotesDataLoader $viewerProposalVotesDataLoader
    ) {}

    public function __invoke(Participant $participant, Argument $args): Promise
    {
        $participantToken = base64_encode(string: $participant->getToken());
        $args->offsetSet(offset: 'token', value: $participantToken);

        return $this->viewerProposalVotesDataLoader->load(key: ['user' => null, 'args' => $args]);
    }
}
