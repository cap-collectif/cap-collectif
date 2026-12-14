<?php

namespace Capco\AppBundle\GraphQL\Resolver\Consultation;

use Capco\AppBundle\Entity\Consultation;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class ConsultationUrlResolver implements QueryInterface
{
    public function __construct(
        protected RouterInterface $router
    ) {}

    public function __invoke(Consultation $consultation): string
    {
        return $this->router->generate(
            name: 'app_project_consultations_show_consultation',
            parameters: [
                'projectSlug' => $consultation
                    ->getStep()
                    ->getProject()
                    ->getSlug(),
                'stepSlug' => $consultation->getStep()->getSlug(),
                'consultationSlug' => $consultation->getSlug(),
            ],
            referenceType: UrlGeneratorInterface::ABSOLUTE_URL
        );
    }
}
