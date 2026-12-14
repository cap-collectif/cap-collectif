<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\ProjectType;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ProjectTypeTitleResolver implements QueryInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {}

    /** @param array{title: string}|ProjectType $projectType */
    public function __invoke(array|ProjectType $projectType): string
    {
        $title = $projectType instanceof ProjectType ? $projectType->getTitle() : $projectType['title'];

        return $this->translator->trans(id: $title, parameters: [], domain: 'CapcoAppBundle');
    }
}
