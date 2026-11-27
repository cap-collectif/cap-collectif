<?php

declare(strict_types=1);

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Repository\Oauth2SSOConfigurationRepository;
use Capco\UserBundle\OpenID\OpenIDOptionsModifier;
use Capco\UserBundle\Security\SessionWithJsonHandler;
use Doctrine\ORM\EntityManagerInterface;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwnerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

#[AsCommand(
    name: 'capco:test:openid-configuration',
    description: 'Prepare the deterministic OpenID configuration used by Cypress.',
)]
final class PrepareOpenIdTestConfigurationCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Oauth2SSOConfigurationRepository $repository,
        private readonly RedisCache $cache,
        private readonly OpenIDOptionsModifier $optionsModifier,
        private readonly ContainerInterface $container,
        private readonly SessionWithJsonHandler $sessionHandler,
        private readonly string $redisPrefix,
        private readonly string $env,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'action',
            InputArgument::REQUIRED,
            'One of: clear, clear-test-sessions, prime-disabled, enable.'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ('test' !== $this->env) {
            throw new \LogicException('This command can only be run in the test environment.');
        }

        $action = $input->getArgument('action');
        if (!\is_string($action) || !\in_array($action, ['clear', 'clear-test-sessions', 'prime-disabled', 'enable'], true)) {
            throw new \InvalidArgumentException('The action must be clear, clear-test-sessions, prime-disabled or enable.');
        }

        if ('clear' === $action) {
            $this->cache->deleteItem($this->getCacheKey());

            return Command::SUCCESS;
        }

        if ('clear-test-sessions' === $action) {
            $this->clearTestSessions($output);

            return Command::SUCCESS;
        }

        $configuration = $this->repository->find('ssoOauth2');
        if (!$configuration instanceof Oauth2SSOConfiguration) {
            throw new \LogicException('The ssoOauth2 fixture configuration is missing.');
        }

        if ('enable' === $action) {
            $configuration->setEnabled(true);
            $this->entityManager->flush();
            $this->cache->deleteItem($this->getCacheKey());

            return Command::SUCCESS;
        }

        if ($configuration->isEnabled()) {
            throw new \LogicException('The OpenID fixture must be disabled before its cache is primed.');
        }

        $this->cache->deleteItem($this->getCacheKey());
        $resourceOwner = $this->container->get('hwi_oauth.resource_owner.openid');
        if (!$resourceOwner instanceof ResourceOwnerInterface) {
            throw new \LogicException('The OpenID resource owner is unavailable.');
        }

        // The resource owner can already be shared by the command container, so
        // explicitly invoke the modifier after clearing Redis. This persists the
        // same disabled fallback that a first login would otherwise cache.
        $this->optionsModifier->modifyOptions(
            [
                'client_id' => $resourceOwner->getOption('client_id'),
                'client_secret' => $resourceOwner->getOption('client_secret'),
                'access_token_url' => $resourceOwner->getOption('access_token_url'),
                'authorization_url' => $resourceOwner->getOption('authorization_url'),
                'infos_url' => $resourceOwner->getOption('infos_url'),
                'logout_url' => $resourceOwner->getOption('logout_url'),
            ],
            $resourceOwner
        );
        if (!$this->cache->getItem($this->getCacheKey())->isHit()) {
            throw new \LogicException('The disabled OpenID configuration cache was not primed.');
        }

        return Command::SUCCESS;
    }

    private function getCacheKey(): string
    {
        return OpenIDOptionsModifier::getCacheKey($this->env);
    }

    private function clearTestSessions(OutputInterface $output): void
    {
        $pattern = $this->redisPrefix . 'session_json_new_test_*';
        $redis = $this->sessionHandler->getRedis();
        $iterator = null;
        $deleted = 0;

        while (false !== ($keys = $redis->scan($iterator, $pattern, 100))) {
            if ([] === $keys) {
                continue;
            }

            $deleted += $redis->del($keys);
        }

        $output->writeln(sprintf('Deleted %d test Redis session keys.', $deleted));
    }
}
