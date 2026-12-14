<?php

namespace Capco\AppBundle\GraphQL\Mutation\FooterSocialNetwork;

use Capco\AppBundle\Entity\FooterSocialNetwork;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\FooterSocialNetworkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class UpdateFooterSocialNetworkMutation implements MutationInterface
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

        $globalId = (string) $input->offsetGet(offset: 'id');
        $id = GlobalId::fromGlobalId(globalId: $globalId)['id'] ?? $globalId;
        $footerSocialNetwork = $this->footerSocialNetworkRepository->find(id: $id);
        if (!$footerSocialNetwork instanceof FooterSocialNetwork) {
            throw new UserError(message: sprintf('FooterSocialNetwork with id: %s not found.', $id));
        }

        $title = $input->offsetGet(offset: 'title');
        if (null !== $title) {
            $footerSocialNetwork->setTitle(title: $title);
        }

        $link = $input->offsetGet(offset: 'link');
        if (null !== $link) {
            $footerSocialNetwork->setLink(link: $link);
        }

        $style = $input->offsetGet(offset: 'style');
        if (null !== $style) {
            $footerSocialNetwork->setStyle(style: $style);
        }

        $isEnabled = $input->offsetGet(offset: 'isEnabled');
        if (null !== $isEnabled) {
            $footerSocialNetwork->setIsEnabled(isEnabled: $isEnabled);
        }

        $position = $input->offsetGet(offset: 'position');
        if (null !== $position) {
            $footerSocialNetwork->setPosition(position: $position);
        }

        $this->entityManager->flush();

        return ['footerSocialNetwork' => $footerSocialNetwork, 'errorCode' => null];
    }
}
