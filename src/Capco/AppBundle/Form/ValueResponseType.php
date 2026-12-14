<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\UserBundle\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ValueResponseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'value', type: TextType::class)
            ->add(child: 'question', type: EntityType::class, options: ['class' => AbstractQuestion::class])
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
            'data_class' => ValueResponse::class,
            'model_class' => ValueResponse::class,
            'allow_extra_fields' => true,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'value_response';
    }
}
