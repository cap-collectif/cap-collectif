<?php

namespace Capco\AppBundle\GraphQL\Resolver\ConsultationStep;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Repository\ConsultationRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Routing\RouterInterface;

class ConsultationStepConsultationBySlugResolver implements QueryInterface
{
    protected $router;

    public function __construct(RouterInterface $router)
    {
        $this->router = $router;
    }

    public function __invoke(ConsultationStep $step, Argument $args): ?Consultation
    {
        $slug = $args->offsetGet(offset: 'slug');

        return $step
            ->getConsultations()
            ->matching(criteria: ConsultationRepository::createSlugCriteria(slug: $slug))
            ->first()
        ;
    }
}
