<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\AbstractSSOConfigurationRepository;
use Capco\UserBundle\OpenID\OpenIDOptionsModifier;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;

class DeleteSSOConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private AbstractSSOConfigurationRepository $repository,
        private LoggerInterface $logger,
        private RedisCache $cache,
        private string $env,
    ) {}

    public function __invoke(Arg $input): array
    {
        $this->formatInput($input);
        $ssoConfigurationId = GlobalId::fromGlobalId($input->offsetGet('id'))['id'];

        $ssoConfiguration = $this->repository->find($ssoConfigurationId);

        if (!$ssoConfiguration) {
            $this->logger->error("Unknown SSO Configuration with id: {$ssoConfigurationId}");

            return [
                'userErrors' => [
                    [
                        'message' => 'SSO Configuration not found.',
                    ],
                ],
            ];
        }

        $this->em->remove($ssoConfiguration);
        $this->em->flush();
        if ($ssoConfiguration instanceof Oauth2SSOConfiguration) {
            $this->cache->deleteItem(OpenIDOptionsModifier::getCacheKey($this->env));
        }

        return ['deletedSsoConfigurationId' => $input->offsetGet('id'), 'userErrors' => []];
    }
}
