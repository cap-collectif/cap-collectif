<?php

namespace Capco\AdminBundle\Admin;

use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class UserAdmin extends CapcoAdmin
{
    /** @var array<string, mixed> */
    protected array $datagridValues = ['_sort_order' => 'DESC', '_sort_by' => 'updatedAt'];

    public function __construct(string $code, string $class, string $baseControllerName)
    {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    public function getBatchActions(): array
    {
        // have to get at least one batch action to display number of users
        $actions = parent::getBatchActions();
        $actions['nothing'] = [
            'label' => '',
            'translation_domain' => 'SonataAdminBundle',
            'ask_confirmation' => false,
        ];

        return $actions;
    }

    public function getExportFormats(): array
    {
        return ['csv'];
    }

    protected function configure(): void
    {
        $this->setTemplate(name: 'list', template: '@CapcoAdmin/User/list.html.twig');
    }

    protected function configureListFields(ListMapper $list): void
    {
        // $this->setTemplate(
        $list
            ->addIdentifier(name: 'username', type: null, fieldDescriptionOptions: [
                'label' => 'global.fullname',
                'template' => '@CapcoAdmin/User/username_list_field.html.twig',
            ])
            ->add(name: 'email')
            ->add(name: 'roles', type: null, fieldDescriptionOptions: [
                'label' => 'global.role',
                'template' => '@CapcoAdmin/User/roles_list_field.html.twig',
            ])
            ->add(name: 'enabled')
            ->add(name: 'isEmailConfirmed', type: null, fieldDescriptionOptions: [
                'label' => 'confirmed-by-email',
                'template' => '@CapcoAdmin/User/email_confirmed_list_field.html.twig',
            ])
            ->add(name: 'locked', type: null, fieldDescriptionOptions: ['editable' => true])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
            ->add(name: 'deletedAccountAt', type: null, fieldDescriptionOptions: ['label' => 'admin.fields.proposal.deleted_at'])
        ;
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'id')
            ->add(name: 'username')
            ->add(name: 'email')
            ->add(name: 'confirmationToken')
            ->add(name: 'locked')
            ->add(name: 'phone', type: null, filterOptions: ['translation_domain' => 'CapcoAppBundle'])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->add(name: 'exportLegacyUsers', pattern: 'export_legacy_users');

        $collection->clearExcept(routeList: ['batch', 'list', 'edit', 'export', 'exportLegacyUsers']);
    }
}
