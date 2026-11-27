<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\AbstractSSOConfigurationRepository;
use Capco\UserBundle\OpenID\OpenIDOptionsModifier;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class ToggleSSOConfigurationStatusMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private AbstractSSOConfigurationRepository $repository,
        private RedisCache $cache,
        private string $env,
    ) {}

    public function __invoke(Argument $input): array
    {
        $this->formatInput($input);
        $ssoConfigurationId = GlobalId::fromGlobalId($input->offsetGet('ssoConfigurationId'))['id'];
        $ssoConfiguration = $this->repository->find($ssoConfigurationId);

        if (!$ssoConfiguration) {
            throw new UserError('SSO configuration is not activated.');
        }

        $ssoConfiguration->setEnabled(!$ssoConfiguration->isEnabled());

        $this->em->flush();
        if ($ssoConfiguration instanceof Oauth2SSOConfiguration) {
            $this->cache->deleteItem(OpenIDOptionsModifier::getCacheKey($this->env));
        }

        return compact('ssoConfiguration');
    }
}
