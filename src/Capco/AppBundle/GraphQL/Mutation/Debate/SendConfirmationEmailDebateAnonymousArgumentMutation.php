<?php

namespace Capco\AppBundle\GraphQL\Mutation\Debate;

use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class SendConfirmationEmailDebateAnonymousArgumentMutation extends AbstractDebateArgumentMutation implements MutationInterface
{
    final public const ALREADY_PUBLISHED_ARGUMENT = 'ALREADY_PUBLISHED_ARGUMENT';

    public function __invoke(Argument $input): array
    {
        try {
            self::checkDebateIsOpen(debate: $this->getDebateFromInput(input: $input, viewer: null));
            $debateArgument = $this->getArgumentFromHash(input: $input);
            $this->checkArgumentIsNotPublished(argument: $debateArgument);
            $this->debateNotifier->sendArgumentConfirmation(argument: $debateArgument);
        } catch (UserError $userError) {
            return ['errorCode' => $userError->getMessage()];
        }

        return compact(var_name: 'debateArgument');
    }

    private function checkArgumentIsNotPublished(DebateAnonymousArgument $argument): void
    {
        if ($argument->isPublished()) {
            throw new UserError(message: self::ALREADY_PUBLISHED_ARGUMENT);
        }
    }
}
