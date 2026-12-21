<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\HighlightedEvent;
use Capco\AppBundle\Entity\HighlightedPost;
use Capco\AppBundle\Entity\HighlightedProject;
use Capco\AppBundle\Entity\HighlightedTheme;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Theme;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class HighlightedContentAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'highlighted_content';

    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'position',
    ];

    protected function configure(): void
    {
        $this->setTemplate(name: 'list', template: '@CapcoAdmin/HighlightedContent/list.html.twig');
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add(name: 'move_actions', type: 'actions', fieldDescriptionOptions: [
                'label' => 'admin.action.highlighted_content.move_actions.label',
                'template' => '@SonataAdmin/CRUD/list__action.html.twig',
                'type' => 'action',
                'code' => 'Action',
                'actions' => [
                    'up' => [
                        'template' => '@CapcoAdmin/HighlightedContent/list__action_up.html.twig',
                    ],
                    'down' => [
                        'template' => '@CapcoAdmin/HighlightedContent/list__action_down.html.twig',
                    ],
                ],
            ])
            ->add(name: 'currentObjectType', type: null, fieldDescriptionOptions: [
                'label' => 'global.contenu',
                'mapped' => false,
                'template' => '@CapcoAdmin/HighlightedContent/list__object.html.twig',
            ])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'label' => 'link_actions',
                'actions' => [
                    'edit' => [],
                    'delete' => [],
                ],
            ])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $subject = $this->getSubject();

        $filters = $this->getModelManager()->getEntityManager(Event::class)->getFilters();
        if (!$filters->isEnabled('softdeleted')) {
            $filters->enable('softdeleted');
        }

        $form->add(name: 'position', type: null, options: [
            'label' => 'global.position',
        ]);

        if ($subject instanceof HighlightedPost) {
            $form->add(name: 'post', type: ModelType::class, options: [
                'label' => 'global.article',
                'class' => Post::class,
            ]);
        } elseif ($subject instanceof HighlightedProject) {
            $form->add(name: 'project', type: ModelType::class, options: [
                'label' => 'global.project',
                'class' => Project::class,
            ]);
        } elseif ($subject instanceof HighlightedEvent) {
            $form->add(name: 'event', type: ModelType::class, options: [
                'label' => 'admin.fields.highlighted_content.event',
                'class' => Event::class,
            ]);
        } elseif ($subject instanceof HighlightedTheme) {
            $form->add(name: 'theme', type: ModelType::class, options: [
                'label' => 'global.theme',
                'class' => Theme::class,
            ]);
        }
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->add(name: 'down', pattern: $this->getRouterIdParameter() . '/down');
        $collection->add(name: 'up', pattern: $this->getRouterIdParameter() . '/up');
    }
}
