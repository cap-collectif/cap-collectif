<?php

namespace Capco\AdminBundle\Admin;

use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class AlphaProjectAdmin extends CapcoAdmin
{
    protected $baseRouteName = 'capco_admin_alpha_project';
    protected $baseRoutePattern = 'alpha/project';

    protected function configureListFields(ListMapper $list): void {}

    protected function configureFormFields(FormMapper $form): void
    {
        // Hack: We need at least one field to display the edit page.
        $form->add(name: 'id');
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void {}

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->add(name: 'editAnalysis', pattern: $this->getRouterIdParameter() . '/analysis');
        $collection->add(name: 'editContributors', pattern: $this->getRouterIdParameter() . '/contributors');
        $collection->add(name: 'indexProposals', pattern: $this->getRouterIdParameter() . '/contributions');
        $collection->add(
            name: 'editDebate',
            pattern: $this->getRouterIdParameter() . '/contributions/debate/{slug}'
        );
        $collection->add(
            name: 'editProposals',
            pattern: $this->getRouterIdParameter() . '/contributions/proposals'
        );
        $collection->add(
            name: 'editQuestionnaireReplies',
            pattern: $this->getRouterIdParameter() . '/contributions/questionnaire/{slug}'
        );
        $collection->add(name: 'editParticipants', pattern: $this->getRouterIdParameter() . '/participants');
        $collection->add(
            name: 'createProposal',
            pattern: $this->getRouterIdParameter() . '/contributions/proposals/{stepId}/create'
        );

        $collection->clearExcept(routeList: [
            'create',
            'editAnalysis',
            'indexProposals',
            'editDebate',
            'editContributors',
            'editProposals',
            'editParticipants',
            'createProposal',
            'editQuestionnaireReplies',
        ]);
    }
}
