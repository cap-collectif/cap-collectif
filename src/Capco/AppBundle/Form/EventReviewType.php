<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\DBAL\Enum\EventReviewRefusedReasonType;
use Capco\AppBundle\DBAL\Enum\EventReviewStatusType;
use Capco\AppBundle\Entity\EventReview;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EventReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'reviewer')
            ->add(child: 'comment', type: TextType::class)
            ->add(child: 'refusedReason', type: ChoiceType::class, options: [
                'choices' => EventReviewRefusedReasonType::$refusedReasons,
            ])
            ->add(child: 'status', type: ChoiceType::class, options: [
                'choices' => EventReviewStatusType::$eventReviewStatus,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => EventReview::class,
            'csrf_protection' => false,
            'translation_domain' => 'CapcoAppBundle',
        ]);
    }
}
