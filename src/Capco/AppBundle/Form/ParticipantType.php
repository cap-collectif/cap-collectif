<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Validator\Constraints\CheckIdentificationCode;
use Capco\AppBundle\Validator\Constraints\CheckPhoneNumber;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ParticipantType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(child: 'firstname', type: null, options: ['trim' => false])
            ->add(child: 'lastname', type: null, options: ['trim' => false])
            ->add(child: 'usageFirstname', type: null, options: ['trim' => false])
            ->add(child: 'usageLastname', type: null, options: ['trim' => false])
            ->add(child: 'username')
            ->add(child: 'email')
            ->add(child: 'dateOfBirth', type: DateTimeType::class, options: [
                'widget' => 'single_text',
            ])
            ->add(child: 'postalAddress')
            ->add(child: 'phone', type: TelType::class, options: [
                'constraints' => [new CheckPhoneNumber()],
            ])
            ->add(child: 'token')
            ->add(child: 'zipCode')
            ->add(child: 'consentInternalCommunication')
            ->add(child: 'consentPrivacyPolicy')
            ->add(child: 'userIdentificationCode', type: EntityType::class, options: [
                'class' => UserIdentificationCode::class,
                'invalid_message' => CheckIdentificationCode::BAD_CODE,
                'constraints' => [new CheckIdentificationCode()],
            ])
            ->add(child: 'media', type: EntityType::class, options: [
                'class' => Media::class,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Participant::class,
            'csrf_protection' => false,
            'translation_domain' => 'CapcoAppBundle',
        ]);
    }
}
