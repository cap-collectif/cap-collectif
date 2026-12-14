<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class UserRegistrationConfirmationUrlResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(User $user): ?string
    {
        return ($token = $user->getConfirmationToken())
            ? $this->router->generate(
                name: 'account_confirm_email',
                parameters: ['token' => $user->getConfirmationToken()],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            )
            : null;
    }
}
