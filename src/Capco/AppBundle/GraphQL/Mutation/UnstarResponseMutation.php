<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;

class UnstarResponseMutation extends StarResponseMutation
{
    use MutationTrait;

    final public const NOT_STARRED = 'NOT_STARRED';

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $argument, User $viewer): array
    {
        try {
            $this->formatInput(input: $argument);
            $response = $this->getResponse(argument: $argument, viewer: $viewer);
            $this->checkIsStarred(response: $response, viewer: $viewer);
            $viewer->removeStarredResponse(response: $response);
            $this->entityManager->flush();
            $this->publish(response: $response);
        } catch (UserError $error) {
            return ['error' => $error->getMessage()];
        }

        return ['response' => $response];
    }

    private function checkIsStarred(AbstractResponse $response, User $viewer): void
    {
        if (!$this->isStarred(response: $response, viewer: $viewer)) {
            throw new UserError(message: self::NOT_STARRED);
        }
    }
}
