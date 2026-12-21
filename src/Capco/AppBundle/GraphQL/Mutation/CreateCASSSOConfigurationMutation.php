<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CreateCASSSOConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * @return array<string, CASSSOConfiguration>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $configuration = new CASSSOConfiguration();
        $configuration->setName(name: $input->offsetGet(offset: 'name'));
        $configuration->setCasServerUrl(casServerUrl: $input->offsetGet(offset: 'casServerUrl'));
        $configuration->setCasVersion(casVersion: $input->offsetGet(offset: 'casVersion'));
        $configuration->setCasCertificateFile(casCertificateFile: self::generateFile(input: $input));

        $this->em->persist($configuration);
        $this->em->flush();

        return ['ssoConfiguration' => $configuration];
    }

    private static function generateFile(Argument $input): string
    {
        $path = getenv(name: 'SYMFONY_CAS_CERTIFICATE_DIRECTORY');
        is_dir(filename: $path) || mkdir(directory: $path);
        $fileURI = $path . '/' . str_replace(search: '', replace: '_', subject: (string) $input->offsetGet(offset: 'name')) . '.crt';
        file_put_contents(filename: $fileURI, data: $input->offsetGet(offset: 'casCertificate'));

        return $fileURI;
    }
}
