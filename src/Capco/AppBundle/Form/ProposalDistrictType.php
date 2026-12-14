<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Validator\Constraints\CheckGeoJson;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProposalDistrictType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->add(child: 'name', type: TextType::class);
        $builder->add(child: 'translations', type: TranslationCollectionType::class, options: [
            'fields' => ['name', 'locale'],
        ]);
        $builder->add(child: 'displayedOnMap', type: CheckboxType::class);
        $builder->add(child: 'geojson', type: TextType::class, options: [
            'constraints' => [new CheckGeoJson()],
        ]);
        $builder->add(child: 'border', type: BorderStyleType::class, options: ['required' => false]);
        $builder->add(child: 'background', type: BackgroundStyleType::class, options: ['required' => false]);
        $builder->addEventSubscriber(subscriber: new CleanDistrictFieldSubscriber());
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => ProposalDistrict::class,
        ]);
    }
}
