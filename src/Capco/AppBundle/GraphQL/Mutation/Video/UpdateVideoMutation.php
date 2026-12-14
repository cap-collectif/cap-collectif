<?php

namespace Capco\AppBundle\GraphQL\Mutation\Video;

use Capco\AppBundle\Entity\Video;
use Capco\AppBundle\Enum\VideoErrorCode;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\VideoRepository;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class UpdateVideoMutation implements MutationInterface
{
    use MutationTrait;
    use VideoTranslationsTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly VideoRepository $videoRepository,
        private readonly UserRepository $userRepository,
        private readonly MediaRepository $mediaRepository,
        private readonly LocaleRepository $localeRepository
    ) {}

    /**
     * @return array{video?: null|Video, errorCode?: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $video = $this->videoRepository->find(id: $input->offsetGet(offset: 'id'));
        if (!$video instanceof Video) {
            return ['video' => null, 'errorCode' => VideoErrorCode::NOT_FOUND];
        }

        $link = trim(string: (string) $input->offsetGet(offset: 'link'));
        if ('' === $link) {
            return ['video' => null, 'errorCode' => VideoErrorCode::LINK_REQUIRED];
        }

        $translations = $input->offsetGet(offset: 'translations') ?? [];
        if (!$this->hasValidTranslations(translations: $translations, defaultLocale: $this->localeRepository->getDefaultCode())) {
            return ['video' => null, 'errorCode' => VideoErrorCode::TITLE_REQUIRED];
        }

        $this->applyTranslations(video: $video, translations: $translations);
        $video->setLink(link: $link);
        $video->setIsEnabled(isEnabled: (bool) ($input->offsetGet(offset: 'isEnabled') ?? $video->getIsEnabled()));
        $video->setPosition(position: (int) ($input->offsetGet(offset: 'position') ?? $video->getPosition()));
        $this->applyAuthorAndMedia(video: $video, input: $input, userRepository: $this->userRepository, mediaRepository: $this->mediaRepository);

        $this->em->flush();

        return ['video' => $video, 'errorCode' => null];
    }
}
