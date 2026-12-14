<?php

namespace Capco\AppBundle\GraphQL\Resolver\OpinionVersion;

use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class OpinionVersionUrlResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(OpinionVersion $version): string
    {
        /** @var OpinionVersion $opinion */
        $opinion = $version->getParent();

        /** @var OpinionType $opinionType */
        $opinionType = $opinion->getOpinionType();

        /** @var AbstractStep $step */
        $step = $opinion->getStep();

        /** @var Project $project */
        $project = $step->getProject();

        return $this->router->generate(
            name: 'app_project_show_opinion_version',
            parameters: [
                'projectSlug' => $project->getSlug(),
                'stepSlug' => $step->getSlug(),
                'opinionTypeSlug' => $opinionType->getSlug(),
                'opinionSlug' => $opinion->getSlug(),
                'versionSlug' => $version->getSlug(),
            ],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );
    }
}
