<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\UserBundle\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class MediaResponseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'question', type: EntityType::class, options: ['class' => MediaQuestion::class])
            ->add(child: 'medias', type: EntityType::class, options: [
                'class' => Media::class,
                'multiple' => true,
                'constraints' => [
                    new Assert\Count(exactly: [
                        'max' => 20,
                        'maxMessage' => 'You must add 20 files or less.',
                    ]),
                ],
            ])
            ->add(child: 'user', type: EntityType::class, options: ['class' => User::class])
            ->add(child: 'participant', type: EntityType::class, options: ['class' => Participant::class])
        ;

        $builder->add(child: 'position', type: HiddenType::class, options: [
            'mapped' => false,
        ]);

        $builder->add(child: AbstractResponse::TYPE_FIELD_NAME, type: HiddenType::class, options: [
            'data' => $this->getBlockPrefix(),
            'mapped' => false,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => MediaResponse::class,
            'model_class' => MediaResponse::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'media_response';
    }
}
