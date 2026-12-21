<?php

namespace Capco\AdminBundle\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelListType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class ProjectAbstractStepAdmin extends CapcoAdmin
{
    /** @var array<string, mixed> */
    protected array $formOptions = [
        'cascade_validation' => true,
    ];

    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'position',
    ];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    public function postRemove($object): void
    {
        // delete linked step
        if ($object->getStep()) {
            $this->entityManager->remove($object->getStep());
        }
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $projectId = null;

        if ($this->hasParentFieldDescription()) {
            // this Admin is embedded
            $project = $this->getParentFieldDescription()
                ->getAdmin()
                ->getSubject()
            ;
            if ($project) {
                $projectId = $project->getId();
            }
        }

        $form
            ->add(name: 'position', type: null, options: [
                'label' => 'global.position',
            ])
            ->add(
                name: 'step',
                type: ModelListType::class,
                options: [
                    'required' => true,
                    'label' => 'project.show.meta.step.title',
                    'translation_domain' => 'CapcoAppBundle',
                    'btn_delete' => false,
                    'btn_add' => 'admin.fields.project_abstractstep.steps_add',
                ],
                fieldDescriptionOptions: [
                    'link_parameters' => ['projectId' => $projectId],
                ]
            )
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['create', 'delete', 'edit', 'show']);
    }
}
