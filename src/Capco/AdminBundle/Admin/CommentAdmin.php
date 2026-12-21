<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventComment;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostComment;
use Capco\AppBundle\Form\Type\TrashedStatusType;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelAutocompleteType;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class CommentAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'comment';

    /** @var array<string, mixed> */
    protected array $datagridValues = ['_sort_order' => 'DESC', '_sort_by' => 'updatedAt'];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly Manager $manager
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    public function getNewInstance(): object
    {
        $subClass = $this->getRequest()->query->get(key: 'subclass');
        // Workaround for author autocompletion
        $subClass = $subClass ?: 'post_comment';
        $object = $this->createNewInstance(class: $this->getSubClass(name: $subClass));
        foreach ($this->getExtensions() as $extension) {
            $extension->alterNewInstance(admin: $this, object: $object);
        }

        return $object;
    }

    public function getViewer()
    {
        return $this->tokenStorage->getToken()->getUser();
    }

    /**
     * @return bool
     */
    public function isViewerSuperAdmin()
    {
        return \is_object(value: $this->getViewer()) && $this->getViewer()->hasRole('ROLE_SUPER_ADMIN');
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'author', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'global.author',
                    'property' => 'email,username',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'authorName', type: null, filterOptions: ['label' => 'admin.fields.comment.author_name'])
            ->add(name: 'authorEmail', type: null, filterOptions: ['label' => 'admin.fields.comment.author_email'])
            ->add(name: 'updatedAt', type: null, filterOptions: ['label' => 'global.maj'])
            ->add(name: 'published', type: null, filterOptions: ['label' => 'global.published'])
            ->add(name: 'type', type: null, filterOptions: [
                'label' => 'comment.type',
                'sub_classes' => $this->getSubClasses(),
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $availableActions['delete'] = [
            'template' => '@CapcoAdmin/Comment/list__action_delete.html.twig',
        ];

        $isModerationEnabled = $this->manager->isActive(name: Manager::moderation_comment);

        $list
            ->addIdentifier(name: 'body', type: null, fieldDescriptionOptions: [
                'label' => 'global.contenu',
                'template' => '@CapcoAdmin/Comment/body_list_field.html.twig',
                'route' => [
                    'name' => 'edit',
                ],
            ])
            ->add(name: 'relatedObject', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.comment.object',
                'template' => '@CapcoAdmin/Comment/object_list_field.html.twig',
                'mapped' => false,
            ])
            ->add(name: 'author', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.author',
                'template' => '@CapcoAdmin/Comment/author_list_field.html.twig',
                'mapped' => false,
            ])
            ->add(name: 'votesCount', type: null, fieldDescriptionOptions: ['label' => 'global.vote.count.label'])
            ->add(name: 'published', type: null, fieldDescriptionOptions: [
                'editable' => false,
                'label' => 'global.published',
            ])
        ;

        if ($isModerationEnabled) {
            $list->add(name: 'moderationStatus', type: null, fieldDescriptionOptions: [
                'label' => 'moderation',
                'accessor' => function ($subject) {
                    $status = strtolower(string: (string) $subject->getModerationStatus());

                    return $this->getTranslator()->trans(id: $status);
                },
            ]);
        }

        $list->add(name: 'updatedAt', type: 'datetime', fieldDescriptionOptions: ['label' => 'global.maj'])->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
            'label' => 'link_actions',
            'actions' => $availableActions,
        ]);
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $subject = $this->getSubject();

        if ($subject instanceof EventComment) {
            $form->add(name: 'event', type: ModelType::class, options: [
                'label' => 'admin.fields.comment.idea',
                'class' => Event::class,
            ]);
        } elseif ($subject instanceof PostComment) {
            $form->add(name: 'post', type: ModelType::class, options: [
                'label' => 'admin.fields.comment.idea',
                'class' => Post::class,
            ]);
        }

        $isModerationEnabled = $this->manager->isActive(name: Manager::moderation_comment);

        $form
            ->add(name: 'body', type: null, options: ['label' => 'global.contenu', 'attr' => ['rows' => 8]])
            ->add(name: 'author', type: ModelAutocompleteType::class, options: [
                'label' => 'global.author',
                'property' => 'username,email',
                'to_string_callback' => fn (User $entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
            ])
            ->add(name: 'authorName', type: null, options: ['label' => 'admin.fields.comment.author_name'])
            ->add(name: 'authorEmail', type: null, options: ['label' => 'admin.fields.comment.author_email'])
            ->add(name: 'published', type: null, options: [
                'label' => 'global.published',
                'disabled' => true,
                'attr' => ['readonly' => true],
            ])
        ;

        $isAuthorAdmin = $subject->getAuthor() ? $subject->getAuthor()->isAdmin() : false;
        $doesRelatedObjectBelongsToProjectAdmin = $subject->getAuthor()
            ? $subject->doesRelatedObjectBelongsToProjectAdmin($subject->getAuthor())
            : false;

        if ($isModerationEnabled && !$isAuthorAdmin && !$doesRelatedObjectBelongsToProjectAdmin) {
            $form->add(name: 'moderationStatus', type: ChoiceType::class, options: [
                'label' => $this->getTranslator()->trans(id: 'moderation'),
                'choices' => [
                    $this->getTranslator()->trans(id: 'pending') => 'PENDING',
                    $this->getTranslator()->trans(id: 'approved') => 'APPROVED',
                    $this->getTranslator()->trans(id: 'rejected') => 'REJECTED',
                ],
            ]);
        }

        $form
            ->add(name: 'trashedStatus', type: TrashedStatusType::class, options: [
                'label' => 'global.is_trashed',
            ])
            ->add(name: 'trashedReason', type: null, options: ['label' => 'admin.fields.comment.trashed_reason'])
            ->add(name: 'pinned', type: null, options: ['label' => 'admin.fields.comment.pinned', 'required' => false])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['batch', 'list', 'create', 'edit', 'delete', 'show']);
    }
}
