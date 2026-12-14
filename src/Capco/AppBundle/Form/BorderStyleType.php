<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Styles\BorderStyle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BorderStyleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->add(child: 'enabled', type: CheckboxType::class);
        $builder->add(child: 'color', type: TextType::class);
        $builder->add(child: 'opacity', type: TextType::class);
        $builder->add(child: 'size', type: IntegerType::class);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => BorderStyle::class,
        ]);
    }
}
