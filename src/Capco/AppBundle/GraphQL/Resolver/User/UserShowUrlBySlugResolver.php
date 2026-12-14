<?php

namespace Capco\AppBundle\GraphQL\Resolver\User;

use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class UserShowUrlBySlugResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(string $slug): string
    {
        return $this->router->generate(
            name: 'capco_user_profile_show_all',
            parameters: compact(var_name: 'slug'),
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );
    }
}
