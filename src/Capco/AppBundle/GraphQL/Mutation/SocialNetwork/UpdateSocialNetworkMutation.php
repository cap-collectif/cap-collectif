<?php

namespace Capco\AppBundle\GraphQL\Mutation\SocialNetwork;

use Capco\AppBundle\Entity\SocialNetwork;
use Capco\AppBundle\Enum\SocialNetworkErrorCode;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\SocialNetworkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class UpdateSocialNetworkMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SocialNetworkRepository $socialNetworkRepository,
        private readonly MediaRepository $mediaRepository
    ) {}

    /**
     * @return array{socialNetwork?: null|SocialNetwork, errorCode?: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $id = (string) $input->offsetGet(offset: 'id');
        $decodedId = GlobalId::fromGlobalId(globalId: $id)['id'] ?? $id;

        $socialNetwork = $this->socialNetworkRepository->find(id: $decodedId);
        if (!$socialNetwork instanceof SocialNetwork) {
            return ['socialNetwork' => null, 'errorCode' => SocialNetworkErrorCode::NOT_FOUND];
        }

        $mediaId = $input->offsetGet(offset: 'media');

        $socialNetwork
            ->setTitle(title: (string) $input->offsetGet(offset: 'title'))
            ->setLink(link: (string) $input->offsetGet(offset: 'link'))
            ->setPosition(position: (int) $input->offsetGet(offset: 'position'))
            ->setIsEnabled(isEnabled: (bool) $input->offsetGet(offset: 'isEnabled'))
        ;

        $socialNetwork->setMedia(media: $mediaId ? $this->mediaRepository->find(id: $mediaId) : null);

        $this->entityManager->flush();

        return ['socialNetwork' => $socialNetwork, 'errorCode' => null];
    }
}
