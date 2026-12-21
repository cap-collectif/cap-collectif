<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Form\Oauth2SSOConfigurationFormType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\OpenID\OpenIDOptionsModifier;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class CreateOauth2SSOConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly RedisCache $cache,
        private readonly string $env,
    ) {}

    /**
     * @return array<string, Oauth2SSOConfiguration>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();
        $ssoConfiguration = new Oauth2SSOConfiguration();

        $form = $this->formFactory->create(
            type: Oauth2SSOConfigurationFormType::class,
            data: $ssoConfiguration
        );
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->em->persist($ssoConfiguration);
        $this->em->flush();
        $this->cache->deleteItem(key: OpenIDOptionsModifier::getCacheKey(environment: $this->env));

        return compact(var_name: 'ssoConfiguration');
    }
}
