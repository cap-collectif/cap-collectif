<?php

namespace Capco\AppBundle\GraphQL\Resolver\Participant;

use Capco\AppBundle\Entity\Participant;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class ParticipantConfirmNewEmailUrlResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(Participant $participant, string $redirectUrl, string $participationCookies): ?string
    {
        $token = $participant->getNewEmailConfirmationToken();

        $parameters = ['token' => $token, 'redirectUrl' => $redirectUrl, 'participationCookies' => $participationCookies];

        return $token
            ? $this->router->generate(
                name: 'participant_confirm_new_email',
                parameters: $parameters,
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            )
            : null;
    }
}
