<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PostSearchType extends AbstractType
{
    public function __construct(
        private readonly Manager $toggleManager
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        if ($this->toggleManager->isActive(name: 'themes')) {
            $builder->add(child: 'theme', type: EntityType::class, options: [
                'required' => false,
                'class' => Theme::class,
                'choice_label' => 'translate.title',
                'label' => 'global.theme',
                'translation_domain' => 'CapcoAppBundle',
                'query_builder' => fn (ThemeRepository $tr) => $tr
                    ->createQueryBuilder(alias: 't')
                    ->where(predicates: 't.isEnabled = :enabled')
                    ->setParameter(key: 'enabled', value: true),
                'placeholder' => 'global.select_themes',
                'attr' => ['onchange' => 'this.form.submit()'],
            ]);
        }

        $builder->add(child: 'project', type: EntityType::class, options: [
            'required' => false,
            'class' => 'CapcoAppBundle:Project',
            'choice_label' => 'title',
            'label' => 'global.participative.project.label',
            'translation_domain' => 'CapcoAppBundle',
            'query_builder' => fn (ProjectRepository $cr) => $cr
                ->createQueryBuilder(alias: 'c')
                ->join(join: 'c.posts', alias: 'p')
                ->where(predicates: 'c.visibility = :visibility')
                ->andWhere('p.displayedOnBlog = true')
                ->setParameter(key: 'visibility', value: ProjectVisibilityMode::VISIBILITY_PUBLIC),
            'placeholder' => 'global.all.projects',
            'attr' => ['onchange' => 'this.form.submit()'],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: ['csrf_protection' => false]);
    }
}
