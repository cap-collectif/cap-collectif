<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Capco\AppBundle\Validator\Constraints\CheckIdentificationCode;
use Capco\AppBundle\Validator\Constraints\CheckPhoneNumber;
use Capco\UserBundle\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PersonalDataFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'firstname', type: TextType::class, options: ['trim' => false])
            ->add(child: 'lastname', type: TextType::class, options: ['trim' => false])
            ->add(child: 'usageFirstname', type: TextType::class, options: ['trim' => false])
            ->add(child: 'usageLastname', type: TextType::class, options: ['trim' => false])
            ->add(child: 'username', type: PurifiedTextType::class, options: [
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
            ->add(child: 'consentInternalCommunication')
            ->add(child: 'consentPrivacyPolicy')
            ->add(child: 'media', type: EntityType::class, options: [
                'class' => Media::class,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => User::class,
            'csrf_protection' => false,
        ]);
    }
}
