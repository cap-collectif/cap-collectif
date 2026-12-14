<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Post;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class ProposalPostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'translations', type: TranslationCollectionType::class, options: [
                'fields' => ['id', 'title', 'body', 'abstract', 'locale'],
            ])
            ->add(child: 'title', type: TextType::class, options: [
                'label' => 'contact.form.title',
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'constraints' => [new NotBlank(options: ['message' => 'contact.title'])],
            ])
            ->add(child: 'abstract', type: TextType::class, options: [
                'label' => 'contact.form.title',
                'required' => false,
                'purify_html' => false,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'body', type: TextType::class, options: [
                'label' => 'contact.form.body',
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'attr' => [
                    'rows' => '10',
                    'cols' => '30',
                ],
                'constraints' => [new NotBlank(options: ['message' => 'contact.no_body'])],
            ])
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'media', type: EntityType::class, options: [
                'class' => Media::class,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Post::class,
            'csrf_protection' => false,
            'translation_domain' => 'CapcoAppBundle',
        ]);
    }
}
