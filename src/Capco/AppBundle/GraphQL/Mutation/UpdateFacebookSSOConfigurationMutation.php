<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\SSO\FacebookSSOConfiguration;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\FacebookSSOConfigurationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UpdateFacebookSSOConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FacebookSSOConfigurationRepository $repository
    ) {}

    /**
     * @return array<string, FacebookSSOConfiguration>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $facebookSSOConfiguration = $this->getConfiguration();

        $facebookSSOConfiguration->setClientId(clientId: $input->offsetGet(offset: 'clientId'));
        $facebookSSOConfiguration->setSecret(secret: $input->offsetGet(offset: 'secret'));
        $facebookSSOConfiguration->setEnabled(enabled: $input->offsetGet(offset: 'enabled'));
        $facebookSSOConfiguration->setName(name: 'Facebook');

        $this->em->flush();

        return compact(var_name: 'facebookSSOConfiguration');
    }

    private function getConfiguration(): FacebookSSOConfiguration
    {
        $configuration = $this->repository->findOneBy(criteria: []);
        if (null === $configuration) {
            $configuration = new FacebookSSOConfiguration();
            $this->em->persist($configuration);
        }

        return $configuration;
    }
}
