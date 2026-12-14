<?php

namespace Capco\UserBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class CapcoUserExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container)
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration(configuration: $configuration, configs: $configs);

        $loader = new Loader\YamlFileLoader(
            container: $container,
            locator: new FileLocator(paths: __DIR__ . '/../Resources/config')
        );
        $loader->load(resource: 'services.yml');

        // Used to tell sonata that we inject class after loading these services
        $container->getDefinition(id: 'sonata.user.admin.group')->setSynthetic(boolean: true);
        $container->getDefinition(id: 'sonata.user.orm.group_manager')->setSynthetic(boolean: true);
    }
}
