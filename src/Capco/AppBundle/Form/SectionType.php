<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Enum\HomePageProjectsSectionConfigurationDisplayMode;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class SectionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'translations', type: TranslationCollectionType::class, options: [
                'fields' => ['title', 'teaser', 'locale'],
                'fields_options' => [
                    'title' => [
                        'required' => true,
                        'constraints' => [new NotBlank()],
                    ],
                ],
            ])
            ->add(child: 'title', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'teaser', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'position', type: NumberType::class)
            ->add(child: 'nbObjects', type: NumberType::class)
            ->add(child: 'enabled', type: CheckboxType::class, options: [
                'required' => true,
                'value' => true,
            ])
            ->add(child: 'isLegendEnabledOnImage', type: CheckboxType::class)
            ->add(child: 'sectionCarrouselElements', type: CollectionType::class, options: [
                'entry_type' => SectionCarrouselElementType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ->add(child: 'displayMode', type: ChoiceType::class, options: [
                'choices' => [
                    HomePageProjectsSectionConfigurationDisplayMode::MOST_RECENT => HomePageProjectsSectionConfigurationDisplayMode::MOST_RECENT,
                    HomePageProjectsSectionConfigurationDisplayMode::CUSTOM => HomePageProjectsSectionConfigurationDisplayMode::CUSTOM,
                ],
            ])
            ->add(child: 'sectionProjects', type: CollectionType::class, options: [
                'entry_type' => SectionProjectType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ->add(child: 'centerLatitude', type: NumberType::class)
            ->add(child: 'centerLongitude', type: NumberType::class)
            ->add(child: 'zoomMap', type: NumberType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Section::class,
            'csrf_protection' => false,
        ]);
    }
}
