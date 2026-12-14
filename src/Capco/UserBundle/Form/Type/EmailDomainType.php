<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Entity\EmailDomain;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EmailDomainType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->add(child: 'value', type: null, options: ['required' => true]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: ['csrf_protection' => false, 'data_class' => EmailDomain::class]);
    }
}
