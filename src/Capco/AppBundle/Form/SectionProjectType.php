<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\Section\SectionProject;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SectionProjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'id')
            ->add(child: 'position')
            ->add(child: 'project', type: RelayNodeType::class, options: ['class' => Project::class])
            ->add(child: 'section', type: RelayNodeType::class, options: ['class' => Section::class])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => SectionProject::class,
        ]);
    }
}
