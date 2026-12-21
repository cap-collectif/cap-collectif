<?php

namespace Capco\AppBundle\GraphQL\Mutation\Font;

use Capco\AppBundle\Font\FontManager;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\FontRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class ChangeFontMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private FontManager $manager,
        private FontRepository $repository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): iterable
    {
        $this->formatInput(input: $args);
        [$headingFontId, $bodyFontId] = [
            GlobalId::fromGlobalId(globalId: $args->offsetGet(offset: 'heading'))['id'],
            GlobalId::fromGlobalId(globalId: $args->offsetGet(offset: 'body'))['id'],
        ];

        if (!$headingFontId) {
            throw new UserError(message: sprintf('Unknown heading font id "%d"', $headingFontId));
        }

        if (!$bodyFontId) {
            throw new UserError(message: sprintf('Unknown body font id "%d"', $bodyFontId));
        }

        [$headingFont, $bodyFont] = [
            $this->repository->find(id: $headingFontId),
            $this->repository->find(id: $bodyFontId),
        ];

        if (!$headingFont) {
            throw new UserError(message: 'Could not find heading font');
        }

        if (!$bodyFont) {
            throw new UserError(message: 'Could not find body font');
        }

        $this->manager->changeHeadingFont(newFont: $headingFont);
        $this->manager->changeBodyFont(newFont: $bodyFont);

        return [
            'fonts' => $this->repository->findAllGroupedByName(),
            'headingFont' => $headingFont,
            'bodyFont' => $bodyFont,
        ];
    }
}
