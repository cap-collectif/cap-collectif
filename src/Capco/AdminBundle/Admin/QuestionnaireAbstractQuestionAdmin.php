<?php

namespace Capco\AdminBundle\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelListType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class QuestionnaireAbstractQuestionAdmin extends CapcoAdmin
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
        // delete linked question
        if ($object->getQuestion()) {
            $this->entityManager->remove($object->getQuestion());
        }
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $questionnaireId = null;

        if ($this->hasParentFieldDescription()) {
            // this Admin is embedded
            $questionnaire = $this->getParentFieldDescription()
                ->getAdmin()
                ->getSubject()
            ;
            if ($questionnaire) {
                $questionnaireId = $questionnaire->getId();
            }
        }

        $form
            ->add(name: 'position', type: null, options: [
                'label' => 'global.position',
                'required' => true,
            ])
            ->add(
                name: 'question',
                type: ModelListType::class,
                options: [
                    'required' => true,
                    'label' => 'admin.fields.questionnaire_abstractquestion.questions',
                    'translation_domain' => 'CapcoAppBundle',
                    'btn_delete' => false,
                    'btn_add' => 'admin.fields.questionnaire_abstractquestion.questions_add',
                ],
                fieldDescriptionOptions: [
                    'link_parameters' => ['questionnaireId' => $questionnaireId],
                ]
            )
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['create', 'delete', 'edit']);
    }
}
