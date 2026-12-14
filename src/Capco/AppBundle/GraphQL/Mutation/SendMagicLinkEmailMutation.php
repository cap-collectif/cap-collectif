<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\ParticipationWorkflow\MagicLinkEmailSender;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class SendMagicLinkEmailMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private MagicLinkEmailSender $magicLinkEmailSender
    ) {}

    /**
     * @return array{'errorCode': null|string, 'confirmationUrl': null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $email = $input->offsetGet(offset: 'email');
        $variant = $input->offsetGet(offset: 'variant');
        $redirectUrl = $input->offsetGet(offset: 'redirectUrl');

        return $this->magicLinkEmailSender->send(email: $email, redirectUrl: $redirectUrl, variant: $variant);
    }
}
