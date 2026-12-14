<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\HubMetadata;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;

class HubMetadataType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $required = $options['hub_metadata_required'];

        $builder
            ->add(child: 'enabled', type: CheckboxType::class)
            ->add(child: 'aiotCode', type: TextType::class, options: [
                'required' => $required,
                'constraints' => $required ? [new NotBlank()] : [],
            ])
            ->add(child: 'folderNumber', type: TextType::class, options: [
                'required' => $required,
                'constraints' => $required ? [new NotBlank()] : [],
            ])
            ->add(child: 'contactEmail', type: EmailType::class, options: [
                'required' => $required,
                'constraints' => $required ? [new NotBlank(), new Email()] : [],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'data_class' => HubMetadata::class,
            'csrf_protection' => false,
            'hub_metadata_required' => false,
        ]);
        $resolver->setAllowedTypes(option: 'hub_metadata_required', allowedTypes: 'bool');
    }
}
