<?php

namespace Capco\AppBundle\GraphQL\Mutation\SocialNetwork;

use Capco\AppBundle\Entity\SocialNetwork;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\MediaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CreateSocialNetworkMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MediaRepository $mediaRepository
    ) {}

    /**
     * @return array{socialNetwork?: null|SocialNetwork, errorCode?: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $mediaId = $input->offsetGet(offset: 'media');

        $socialNetwork = (new SocialNetwork())
            ->setTitle(title: (string) $input->offsetGet(offset: 'title'))
            ->setLink(link: (string) $input->offsetGet(offset: 'link'))
            ->setPosition(position: (int) $input->offsetGet(offset: 'position'))
            ->setIsEnabled(isEnabled: (bool) ($input->offsetGet(offset: 'isEnabled') ?? false))
        ;

        if ($mediaId) {
            $socialNetwork->setMedia(media: $this->mediaRepository->find(id: $mediaId));
        }

        $this->entityManager->persist($socialNetwork);
        $this->entityManager->flush();

        return ['socialNetwork' => $socialNetwork, 'errorCode' => null];
    }
}
