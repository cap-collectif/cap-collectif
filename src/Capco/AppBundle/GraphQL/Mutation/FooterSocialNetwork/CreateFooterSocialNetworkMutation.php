<?php

namespace Capco\AppBundle\GraphQL\Mutation\FooterSocialNetwork;

use Capco\AppBundle\Entity\FooterSocialNetwork;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\FooterSocialNetworkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CreateFooterSocialNetworkMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly FooterSocialNetworkRepository $footerSocialNetworkRepository,
        private readonly EntityManagerInterface $entityManager
    ) {}

    /**
     * @return array{footerSocialNetwork: null|FooterSocialNetwork, errorCode: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        if ($errorCode = FooterSocialNetworkInputValidator::getErrorCode(input: $input)) {
            return ['footerSocialNetwork' => null, 'errorCode' => $errorCode];
        }

        $position = $input->offsetGet(offset: 'position');

        $footerSocialNetwork = (new FooterSocialNetwork())
            ->setTitle(title: (string) $input->offsetGet(offset: 'title'))
            ->setLink(link: (string) $input->offsetGet(offset: 'link'))
            ->setStyle(style: (string) $input->offsetGet(offset: 'style'))
            ->setPosition(position: $position ?? $this->footerSocialNetworkRepository->getNextPosition())
        ;

        $isEnabled = $input->offsetGet(offset: 'isEnabled');
        if (null !== $isEnabled) {
            $footerSocialNetwork->setIsEnabled(isEnabled: $isEnabled);
        }

        $this->entityManager->persist($footerSocialNetwork);
        $this->entityManager->flush();

        return ['footerSocialNetwork' => $footerSocialNetwork, 'errorCode' => null];
    }
}
