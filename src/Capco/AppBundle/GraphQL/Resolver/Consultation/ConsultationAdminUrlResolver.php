<?php

namespace Capco\AppBundle\GraphQL\Resolver\Consultation;

use Capco\AppBundle\Entity\Consultation;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\RouterInterface;

class ConsultationAdminUrlResolver implements QueryInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {}

    public function __invoke(Consultation $consultation): string
    {
        return $this->router->generate(
            name: 'admin_capco_app_consultation_edit',
            parameters: ['id' => $consultation->getId()],
            referenceType: RouterInterface::ABSOLUTE_URL
        );
    }
}
