<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UpdateCASSSOConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    final public const CONFIGURATION_NOT_FOUND = 'CONFIGURATION_NOT_FOUND';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $resolver
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $configuration = $this->getConfiguration(input: $input, viewer: $viewer);
            self::updateConfiguration(input: $input, configuration: $configuration);
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        $this->em->flush();

        return ['ssoConfiguration' => $configuration];
    }

    private static function updateConfiguration(
        Argument $input,
        CASSSOConfiguration $configuration
    ): void {
        $configuration->setName(name: $input->offsetGet(offset: 'name'));
        $configuration->setCasServerUrl(casServerUrl: $input->offsetGet(offset: 'casServerUrl'));
        $configuration->setCasVersion(casVersion: $input->offsetGet(offset: 'casVersion'));

        file_put_contents(
            filename: $configuration->getCasCertificateFile(),
            data: $input->offsetGet(offset: 'casCertificate')
        );
    }

    private function getConfiguration(Argument $input, User $viewer): CASSSOConfiguration
    {
        $configuration = $this->resolver->resolve(uuidOrGlobalId: $input->offsetGet(offset: 'id'), userOrAnon: $viewer);
        if (!$configuration instanceof CASSSOConfiguration) {
            throw new UserError(message: self::CONFIGURATION_NOT_FOUND);
        }

        return $configuration;
    }
}
