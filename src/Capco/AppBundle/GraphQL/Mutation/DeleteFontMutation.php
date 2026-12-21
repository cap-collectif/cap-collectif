<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Font\FontManager;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\FontRepository;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;

class DeleteFontMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private FontManager $manager,
        private FontRepository $repository,
        private LoggerInterface $logger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input): array
    {
        $this->formatInput(input: $input);
        $fontGlobalId = $input->offsetGet(offset: 'id');
        $fontId = GlobalId::fromGlobalId(globalId: $fontGlobalId)['id'];
        $font = $this->repository->find(id: $fontId);

        if (!$font) {
            $this->logger->error(message: 'Unknown font with id: ' . $fontId);

            return [
                'userErrors' => [
                    [
                        'message' => 'Font not found.',
                    ],
                ],
            ];
        }

        try {
            $this->manager->deleteFont(toDelete: $font);
        } catch (\InvalidArgumentException) {
            return [
                'userErrors' => [
                    [
                        'message' => 'Tried to remove a non-custom font.',
                    ],
                ],
            ];
        }

        $bodyFont = $this->repository->getCurrentBodyFont();
        $headingFont = $this->repository->getCurrentHeadingFont();

        return [
            'deletedFontId' => $fontGlobalId,
            'userErrors' => [],
            'bodyFont' => $bodyFont,
            'headingFont' => $headingFont,
        ];
    }
}
