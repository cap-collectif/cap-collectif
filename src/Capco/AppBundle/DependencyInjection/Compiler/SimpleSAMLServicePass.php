<?php

namespace Capco\AppBundle\DependencyInjection\Compiler;

use Capco\AppBundle\Helper\EnvHelper;
use Capco\UserBundle\Authenticator\SamlAuthenticator;
use Capco\UserBundle\Authenticator\SimplePreAuthenticator;
use Capco\UserBundle\Security\Core\User\SamlUserProvider;
use Capco\UserBundle\Security\Http\Logout\Handler\SAMLLogoutHandler;
use SimpleSAML\Auth\Simple;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class SimpleSAMLServicePass implements CompilerPassInterface
{
    /**
     * You can modify the container here before it is dumped to PHP code.
     *
     * @api
     */
    public function process(ContainerBuilder $container)
    {
        /*
         * If SAML is not enabled which is the case 99% of time,
         * we disable all SAML services.
         */
        if (!EnvHelper::get(key: 'SYMFONY_LOGIN_SAML_ALLOWED')) {
            $container->removeDefinition(id: Simple::class);
            $container->removeDefinition(id: SamlAuthenticator::class);
            $container->removeDefinition(id: SamlUserProvider::class);
            $container->removeDefinition(id: 'simplesamlphp.authenticator');
            $container->removeDefinition(id: 'simplesamlphp.logout_handler');
            $container->removeDefinition(id: 'simplesamlphp.auth');

            $definitionSimplePreAuthenticator = $container->getDefinition(
                id: SimplePreAuthenticator::class
            );
            $definitionSimplePreAuthenticator->setArgument(key: '$samlAuthenticator', value: null);

            $definitionLogoutSuccessHandler = $container->getDefinition(id: SAMLLogoutHandler::class);
            $definitionLogoutSuccessHandler->setArgument(key: '$samlClient', value: null);
        }
    }
}
