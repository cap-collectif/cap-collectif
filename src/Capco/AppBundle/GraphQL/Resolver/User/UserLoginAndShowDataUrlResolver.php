<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class UserLoginAndShowDataUrlResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(User $user): string
    {
        return $this->router->generate(
            name: 'capco_profile_data_login',
            parameters: ['token' => $user->getNotificationsConfiguration()->getUnsubscribeToken()],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );
    }
}
