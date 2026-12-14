<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Validator\Constraints\PasswordComplexity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\NotBlank;

class ChangePasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $constraint = [
            new NotBlank(),
            new UserPassword(options: ['message' => 'user.password.not_current']),
        ];
        $builder
            ->add(child: 'current_password', type: PasswordType::class, options: [
                'mapped' => false,
                'constraints' => $constraint,
            ])
            ->add(child: 'new_password', type: TextType::class, options: [
                'mapped' => false,
                'constraints' => [new PasswordComplexity(), new NotBlank()],
            ])
        ;
    }
}
