<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Form\MediaResponseType;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Capco\AppBundle\Form\ValueResponseType;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Validator\Constraints\PasswordComplexity;
use Capco\UserBundle\Entity\UserType;
use Infinite\FormBundle\Form\Type\PolyCollectionType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Valid;

class ApiRegistrationFormType extends AbstractType
{
    public function __construct(
        private readonly Manager $toggleManager
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        // disable password repeated
        $builder->remove(name: 'plainPassword')->add(child: 'plainPassword', type: PasswordType::class, options: [
            'constraints' => [new PasswordComplexity(), new NotBlank()],
        ]);
        $builder
            ->add(child: 'username', type: PurifiedTextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'strip_tags' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'email', type: EmailType::class, options: ['required' => true])
            ->add(child: 'roles', type: CollectionType::class, options: ['entry_type' => TextType::class])
        ;

        $builder->add(child: 'captcha', type: CaptchaType::class, options: ['validation_groups' => ['registration']]);

        if ($this->toggleManager->isActive(name: 'user_type')) {
            $builder->add(child: 'userType', type: RelayNodeType::class, options: [
                'required' => false,
                'class' => UserType::class,
            ]);
        }

        if ($this->toggleManager->isActive(name: 'zipcode_at_register')) {
            $builder->add(child: 'zipcode', type: null, options: ['required' => false]);
        }

        $builder
            ->add(child: 'consentInternalCommunication', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'consentExternalCommunication', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'responses', type: PolyCollectionType::class, options: [
                'allow_add' => true,
                'allow_delete' => false,
                'by_reference' => false,
                // Suppression d'index_property lors de l'inscription car il posait problème, pourquoi ? Seul le mystère nous le dira
                'types' => [ValueResponseType::class, MediaResponseType::class],
                'type_name' => AbstractResponse::TYPE_FIELD_NAME,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'constraints' => new Valid(),
            'validation_groups' => ['registration'],
        ]);
    }
}
