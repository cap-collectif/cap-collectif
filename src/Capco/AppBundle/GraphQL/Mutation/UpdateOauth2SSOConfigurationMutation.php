<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Form\Oauth2SSOConfigurationFormType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\Oauth2SSOConfigurationRepository;
use Capco\UserBundle\OpenID\OpenIDOptionsModifier;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateOauth2SSOConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly Oauth2SSOConfigurationRepository $repository,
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
        $id = GlobalId::fromGlobalId(globalId: $values['id'])['id'];

        $ssoConfiguration = $this->repository->find(id: $id);
        unset($values['id']);

        if (!$ssoConfiguration) {
            throw new UserError(message: 'Oauth2 configuration not found.');
        }

        $form = $this->formFactory->create(
            type: Oauth2SSOConfigurationFormType::class,
            data: $ssoConfiguration
        );
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        $this->em->flush();
        $this->cache->deleteItem(key: OpenIDOptionsModifier::getCacheKey(environment: $this->env));

        return compact(var_name: 'ssoConfiguration');
    }
}
