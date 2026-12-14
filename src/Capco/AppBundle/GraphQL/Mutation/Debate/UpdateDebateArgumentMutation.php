<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UpdateDebateArgumentMutation extends AbstractDebateArgumentMutation implements MutationInterface
{
    use MutationTrait;

    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $debateArgument = $this->getArgument(input: $input, viewer: $viewer);
            $this->checkUpdateRightsOnArgument(argument: $debateArgument);
            $debateArgument->setBody(body: strip_tags(string: (string) $input->offsetGet(offset: 'body')));

            $this->em->flush();
            $this->indexer->index(entityFQN: DebateArgument::class, identifier: $debateArgument->getId());
            $this->indexer->finishBulk();
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        return compact(var_name: 'debateArgument');
    }
}
