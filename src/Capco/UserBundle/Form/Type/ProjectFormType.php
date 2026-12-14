<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectType;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProjectFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'title', type: PurifiedTextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'strip_tags' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'projectType', type: EntityType::class, options: [
                'required' => false,
                'class' => ProjectType::class,
            ])
            ->add(child: 'locale', type: EntityType::class, options: [
                'required' => false,
                'class' => Locale::class,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: ['data_class' => Project::class, 'csrf_protection' => false]);
    }
}
