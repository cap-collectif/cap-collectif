<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GlobalDistrictType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(child: 'translations', type: TranslationCollectionType::class, options: [
            'fields' => ['id', 'name', 'locale', 'titleOnMap', 'description'],
        ]);
        $builder->add(child: 'displayedOnMap', type: CheckboxType::class);
        $builder->add(child: 'geojson', type: TextType::class);
        $builder->add(child: 'border', type: BorderStyleType::class, options: ['required' => false]);
        $builder->add(child: 'background', type: BackgroundStyleType::class, options: ['required' => false]);
        $builder->add(child: 'cover');
        $builder->addEventSubscriber(subscriber: new CleanDistrictFieldSubscriber());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => GlobalDistrict::class,
        ]);
    }
}
