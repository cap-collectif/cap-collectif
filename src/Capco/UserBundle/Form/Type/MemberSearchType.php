<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Form\Type\RelayNodeType;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MemberSearchType extends AbstractType
{
    public function __construct(
        private readonly Manager $toggleManager
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder->add(child: 'sort', type: ChoiceType::class, options: [
            'required' => false,
            'choices' => array_flip(array: User::$sortOrderLabels),
            'translation_domain' => 'CapcoAppBundle',
            'label' => 'user.index.sort.label',
            'placeholder' => false,
            'attr' => ['onchange' => 'this.form.submit()'],
        ]);
        if ($this->toggleManager->isActive(name: 'user_type')) {
            $builder->add(child: 'userType', type: RelayNodeType::class, options: [
                'required' => false,
                'class' => 'CapcoUserBundle:UserType',
                'choice_label' => 'name',
                'label' => 'user.index.user_type.label',
                'translation_domain' => 'CapcoAppBundle',
                'placeholder' => 'user.index.user_type.all_types',
                'attr' => ['onchange' => 'this.form.submit()'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: ['csrf_protection' => false]);
    }
}
