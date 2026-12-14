<?php

namespace Capco\AppBundle\GraphQL\Resolver\SSO;

use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\AppBundle\Helper\SplFileInfo;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class CasCertificateContentResolver implements QueryInterface
{
    public function __construct(
        /**
         * @var SplFileInfo the SplFileInfo service
         */
        protected SplFileInfo $splFileInfo
    ) {}

    public function __invoke(CASSSOConfiguration $configuration): string
    {
        $content = $this->splFileInfo->buildFile(fileName: $configuration->getCasCertificateFile())->getContents();

        if ($content) {
            return $content;
        }

        throw new \RuntimeException(message: 'certificate not found : ' . $configuration->getCasCertificateFile());
    }
}
