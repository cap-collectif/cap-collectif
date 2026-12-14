<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class GraphQLExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'graphql_offset_to_cursor', callable: [
                GraphQLRuntime::class,
                'getOffsetToCursor',
            ]),
            new TwigFunction(name: 'graphql_list_collect_steps', callable: [
                GraphQLRuntime::class,
                'getCollectSteps',
            ]),
            new TwigFunction(name: 'graphql_list_questionnaires', callable: [
                GraphQLRuntime::class,
                'getQuestionnaires',
            ]),
            new TwigFunction(name: 'graphql_list_consultations', callable: [
                GraphQLRuntime::class,
                'getConsultations',
            ]),
            new TwigFunction(name: 'graphql_list_projects', callable: [GraphQLRuntime::class, 'getProjects']),
        ];
    }
}
