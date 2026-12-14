<?php

namespace Capco\AppBundle\GraphQL\Resolver\SSO;

use Capco\AppBundle\Entity\SSO\AbstractSSOConfiguration;
use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\AppBundle\Entity\SSO\FacebookSSOConfiguration;
use Capco\AppBundle\Entity\SSO\FranceConnectSSOConfiguration;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver as BaseTypeResolver;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class TypeResolver implements QueryInterface
{
    public function __construct(
        private readonly BaseTypeResolver $typeResolver
    ) {}

    public function __invoke(AbstractSSOConfiguration $data): Type
    {
        if ($data instanceof Oauth2SSOConfiguration) {
            return $this->typeResolver->resolve(alias: 'InternalOauth2SSOConfiguration');
        }

        if ($data instanceof FranceConnectSSOConfiguration) {
            return $this->typeResolver->resolve(alias: 'InternalFranceConnectSSOConfiguration');
        }

        if ($data instanceof FacebookSSOConfiguration) {
            return $this->typeResolver->resolve(alias: 'InternalFacebookSSOConfiguration');
        }

        if ($data instanceof CASSSOConfiguration) {
            return $this->typeResolver->resolve(alias: 'InternalCASSSOConfiguration');
        }

        throw new UserError(message: 'Could not resolve type of SSO Configuration.');
    }
}
