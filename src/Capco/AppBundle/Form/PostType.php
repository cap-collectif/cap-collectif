<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostAuthor;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Sonata\AdminBundle\Form\Type\CollectionType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'translations', type: TranslationCollectionType::class, options: [
                'fields' => ['title', 'abstract', 'body', 'metaDescription', 'locale'],
                'fields_options' => [
                    'body' => [
                        'required' => true,
                        'purify_html' => true,
                        'purify_html_profile' => 'admin',
                    ],
                    'title' => [
                        'required' => true,
                    ],
                    'abstract' => [
                        'required' => false,
                    ],
                    'metaDescription' => [
                        'required' => false,
                    ],
                ],
            ])
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'displayedOnBlog', type: CheckboxType::class, options: [
                'required' => true,
            ])
            ->add(child: 'isPublished', type: CheckboxType::class, options: [
                'required' => true,
            ])
            ->add(child: 'publishedAt', type: DateTimeType::class, options: [
                'required' => true,
                'widget' => 'single_text',
            ])
            ->add(child: 'commentable', type: CheckboxType::class, options: [
                'required' => true,
            ])
            ->add(child: 'customCode', type: TextareaType::class, options: [
                'required' => false,
            ])
            ->add(child: 'media', type: RelayNodeType::class, options: [
                'class' => Media::class,
            ])
            ->add(child: 'projects', type: CollectionType::class, options: [
                'entry_type' => RelayNodeType::class,
                'entry_options' => ['class' => Project::class],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ->add(child: 'proposals', type: CollectionType::class, options: [
                'entry_type' => RelayNodeType::class,
                'entry_options' => ['class' => Proposal::class],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ->add(child: 'authors', type: CollectionType::class, options: [
                'entry_type' => RelayNodeType::class,
                'entry_options' => ['class' => PostAuthor::class],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ->add(child: 'themes', type: CollectionType::class, options: [
                'entry_type' => RelayNodeType::class,
                'entry_options' => ['class' => Theme::class],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Post::class,
            'csrf_protection' => false,
        ]);
    }
}
