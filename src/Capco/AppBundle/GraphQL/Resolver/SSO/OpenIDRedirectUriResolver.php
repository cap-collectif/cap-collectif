<?php

namespace Capco\AppBundle\GraphQL\Resolver\SSO;

use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\RouterInterface;

class OpenIDRedirectUriResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(): string
    {
        return $this->router->generate(name: 'openid_login', parameters: [], referenceType: RouterInterface::ABSOLUTE_URL);
    }
}
