<?php

namespace Capco\AppBundle\GraphQL\Resolver\Type;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\Interfaces\SluggableInterface;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Page;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class NodeSlugTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke(SluggableInterface $node): Type
    {
        if ($node instanceof Organization) {
            return $this->typeResolver->resolve(alias: 'InternalOrganization');
        }
        if ($node instanceof GlobalDistrict) {
            return $this->typeResolver->resolve(alias: 'InternalGlobalDistrict');
        }
        if ($node instanceof ProposalDistrict) {
            return $this->typeResolver->resolve(alias: 'InternalProposalDistrict');
        }
        if ($node instanceof Page) {
            return $this->typeResolver->resolve(alias: 'InternalPage');
        }
        if ($node instanceof Project) {
            return $this->typeResolver->resolve(alias: 'InternalProject');
        }
        $nodeClass = $node::class;
        if (str_contains(haystack: $nodeClass, needle: 'CollectStep')) {
            return $this->typeResolver->resolve(alias: 'InternalCollectStep');
        }
        if (str_contains(haystack: $nodeClass, needle: 'SelectionStep')) {
            return $this->typeResolver->resolve(alias: 'InternalSelectionStep');
        }
        if (str_contains(haystack: $nodeClass, needle: 'OtherStep')) {
            return $this->typeResolver->resolve(alias: 'OtherStep');
        }
        if (str_contains(haystack: $nodeClass, needle: 'ConsultationStep')) {
            return $this->typeResolver->resolve(alias: 'InternalConsultationStep');
        }
        if (str_contains(haystack: $nodeClass, needle: 'PresentationStep')) {
            return $this->typeResolver->resolve(alias: 'PresentationStep');
        }
        if (str_contains(haystack: $nodeClass, needle: 'RankingStep')) {
            return $this->typeResolver->resolve(alias: 'RankingStep');
        }
        if (str_contains(haystack: $nodeClass, needle: 'QuestionnaireStep')) {
            return $this->typeResolver->resolve(alias: 'InternalQuestionnaireStep');
        }
        if (str_contains(haystack: $nodeClass, needle: 'DebateStep')) {
            return $this->typeResolver->resolve(alias: 'InternalDebateStep');
        }

        throw new UserError(message: 'Could not resolve type of Node.');
    }
}
