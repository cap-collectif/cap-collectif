<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectType;
use Capco\AppBundle\Repository\ThemeRepository;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProjectSearchType extends AbstractType
{
    public function __construct(
        private readonly Manager $toggleManager
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'term', type: SearchType::class, options: [
                'required' => false,
            ])
            ->add(child: 'orderBy', type: ChoiceType::class, options: [
                'required' => false,
                'choices' => Project::$sortOrderLabels,
                'placeholder' => false,
            ])
        ;

        $builder->add(child: 'type', type: EntityType::class, options: [
            'required' => false,
            'class' => ProjectType::class,
            'choice_value' => 'slug',
        ]);

        if ($this->toggleManager->isActive(name: 'themes')) {
            $builder->add(child: 'theme', type: EntityType::class, options: [
                'required' => false,
                'class' => 'CapcoAppBundle:Theme',
                'choice_value' => 'slug',
                'query_builder' => fn (ThemeRepository $tr) => $tr
                    ->createQueryBuilder(alias: 't')
                    ->where(predicates: 't.isEnabled = :enabled')
                    ->setParameter(key: 'enabled', value: true),
                'placeholder' => 'global.select_themes',
            ]);
        }

        $builder->add(child: 'page', type: IntegerType::class, options: ['required' => false]);
        $builder->add(child: 'archived', type: TextType::class, options: ['required' => false]);

        if ($this->toggleManager->isActive(name: 'project_form')) {
            $builder->add(child: 'limit', type: IntegerType::class, options: ['required' => false]);
        }
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
        ]);
    }

    public function getBlockPrefix()
    {
        return '';
    }
}
