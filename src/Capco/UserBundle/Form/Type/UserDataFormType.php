<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Validator\Constraints\CheckIdentificationCode;
use Capco\AppBundle\Validator\Constraints\CheckPhoneNumber;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Entity\UserType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class UserDataFormType extends AbstractType
{
    public function __construct(
        private readonly Manager $toggleManager
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(child: 'firstname', type: PurifiedTextType::class, options: [
                'purify_html' => true,
                'strip_tags' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'lastname', type: PurifiedTextType::class, options: [
                'strip_tags' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'postalAddress', type: PurifiedTextType::class, options: [
                'strip_tags' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'address', type: PurifiedTextType::class, options: [
                'strip_tags' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'address2', type: PurifiedTextType::class, options: [
                'strip_tags' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'zipCode')
            ->add(child: 'city', type: PurifiedTextType::class, options: [
                'strip_tags' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'phone', type: TelType::class, options: [
                'constraints' => [new CheckPhoneNumber()],
            ])
            ->add(child: 'email', type: EmailType::class)
            ->add(child: 'phoneConfirmed')
            ->add(child: 'birthPlace')
            ->add(child: 'dateOfBirth', type: DateType::class, options: [
                'widget' => 'single_text',
            ])
            ->add(child: 'gender', type: ChoiceType::class, options: ['choices' => array_keys(array: User::getGenderList())])
            ->add(child: 'userIdentificationCode', type: EntityType::class, options: [
                'class' => UserIdentificationCode::class,
                'invalid_message' => CheckIdentificationCode::BAD_CODE,
                'constraints' => [new CheckIdentificationCode()],
            ])
            ->add(child: 'twitterUrl', type: UrlType::class)
            ->add(child: 'instagramUrl', type: UrlType::class)
            ->add(child: 'facebookUrl', type: UrlType::class)
            ->add(child: 'linkedInUrl', type: UrlType::class)
            ->add(child: 'username', type: PurifiedTextType::class, options: [
                'strip_tags' => true,
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'neighborhood')
            ->add(child: 'media')
            ->add(child: 'profilePageIndexed', type: CheckboxType::class)
            ->add(child: 'websiteUrl', type: UrlType::class)
            ->add(child: 'biography', type: TextareaType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'constraints' => [new Assert\Length(exactly: [
                    'max' => 246,
                    'maxMessage' => 'MAX_LENGTH_EXCEEDED',
                ])],
            ])
            ->add(child: 'locked', type: CheckboxType::class)
            ->add(child: 'vip', type: CheckboxType::class)
            ->add(child: 'enabled', type: CheckboxType::class)
            ->add(child: 'roles', type: CollectionType::class, options: [
                'entry_type' => TextType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
        ;
        $builder->add(child: 'subscribedToProposalNews', type: CheckboxType::class);
        if ($this->toggleManager->isActive(name: 'user_type')) {
            $builder->add(child: 'userType', type: RelayNodeType::class, options: [
                'required' => false,
                'class' => UserType::class,
                'empty_data' => null,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'data_class' => User::class,
            'csrf_protection' => false,
            'stepId' => null,
            'constraints' => [
                new UniqueEntity(fields: [
                    'entityClass' => User::class,
                    'fields' => 'email',
                    'message' => 'EMAIL_ALREADY_USED',
                ]),
            ],
        ]);
    }
}
