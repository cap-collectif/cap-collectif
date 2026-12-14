<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\District\DistrictTranslation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GlobalDistrictTranslationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->add(child: 'name', type: TextType::class);
        $builder->add(child: 'locale', type: TextType::class);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => DistrictTranslation::class,
        ]);
    }
}
