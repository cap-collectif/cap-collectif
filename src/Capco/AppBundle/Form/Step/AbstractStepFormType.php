<?php

namespace Capco\AppBundle\Form\Step;

use Capco\AppBundle\Entity\Interfaces\ParticipativeStepInterface;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Form\RequirementType;
use Capco\AppBundle\Form\Type\OrderedCollectionType;
use Capco\AppBundle\Validator\Constraints\CheckboxRequirementHasLabel;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

abstract class AbstractStepFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('type', null, [
                'mapped' => false,
            ])
            ->add('body')
            ->add('bodyUsingJoditWysiwyg')
            ->add('title', TextType::class, [
                'empty_data' => '',
            ])
            ->add('label')
            ->add('startAt', DateTimeType::class, [
                'widget' => 'single_text',
            ])
            ->add('endAt', DateTimeType::class, [
                'widget' => 'single_text',
            ])
            ->add('metaDescription')
            ->add('customCode')
            ->add('cover', EntityType::class, [
                'required' => false,
                'class' => Media::class,
            ])
            ->add('isEnabled')
            ->add('requirementsReason')
            ->add('requirements', OrderedCollectionType::class, [
                'entry_type' => RequirementType::class,
                'on_update' => static function (
                    Requirement $itemFromDb,
                    Requirement $itemFromUser
                ) {
                    $itemFromDb
                        ->setLabel($itemFromUser->getLabel())
                        ->setType($itemFromUser->getType())
                        ->setOptional($itemFromUser->isOptional())
                    ;
                },
                'constraints' => [new CheckboxRequirementHasLabel(), new Callback(static function ($requirements, ExecutionContextInterface $context) use ($builder): void {
                    $types = array_map(static fn (Requirement $requirement) => $requirement->getType(), is_array($requirements) ? $requirements : $requirements->toArray());
                    foreach ($requirements as $requirement) {
                        if ($builder->getData() instanceof ConsultationStep && $requirement->isOptional()) {
                            $context->buildViolation('Consultation requirements cannot be optional.')->addViolation();
                        }
                        if ($requirement->isUsageName()) {
                            $parentType = Requirement::USAGE_FIRSTNAME === $requirement->getType() ? Requirement::FIRSTNAME : Requirement::LASTNAME;
                            if (!\in_array($parentType, $types, true)) {
                                $context->buildViolation('admin.requirements.usual-name-needs-legal-name')->addViolation();
                            }
                        }
                    }
                })],
            ])
        ;
        if ($builder->getData() instanceof ParticipativeStepInterface || $builder->getData() instanceof OtherStep) {
            $builder->add('timeless');
        }
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'csrf_protection' => false,
            'data_class' => AbstractStep::class,
        ]);
    }
}
