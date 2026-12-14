<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class UserUrlResolver implements QueryInterface
{
    public function __construct(
        protected RouterInterface $router
    ) {}

    public function __invoke(User $user): string
    {
        if ($user->isAnonymized()) {
            return '';
        }

        return $this->router->generate(
            name: 'capco_user_profile_show_all',
            parameters: ['slug' => $user->getSlug()],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );
    }

    public function getBySlug(string $slug): ?string
    {
        if ('' === $slug) {
            return null;
        }

        return $this->router->generate(
            name: 'capco_user_profile_show_all',
            parameters: ['slug' => $slug],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );
    }
}
