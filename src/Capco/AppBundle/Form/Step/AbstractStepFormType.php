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
            ->add(child: 'type', type: null, options: [
                'mapped' => false,
            ])
            ->add(child: 'body')
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'title', type: TextType::class, options: [
                'empty_data' => '',
            ])
            ->add(child: 'label')
            ->add(child: 'startAt', type: DateTimeType::class, options: [
                'widget' => 'single_text',
            ])
            ->add(child: 'endAt', type: DateTimeType::class, options: [
                'widget' => 'single_text',
            ])
            ->add(child: 'metaDescription')
            ->add(child: 'customCode')
            ->add(child: 'cover', type: EntityType::class, options: [
                'required' => false,
                'class' => Media::class,
            ])
            ->add(child: 'isEnabled')
            ->add(child: 'requirementsReason')
            ->add(child: 'requirements', type: OrderedCollectionType::class, options: [
                'entry_type' => RequirementType::class,
                'on_update' => static function (
                    Requirement $itemFromDb,
                    Requirement $itemFromUser
                ) {
                    $itemFromDb
                        ->setLabel(label: $itemFromUser->getLabel())
                        ->setType(type: $itemFromUser->getType())
                        ->setOptional(optional: $itemFromUser->isOptional())
                    ;
                },
                'constraints' => [new CheckboxRequirementHasLabel(), new Callback(callback: static function ($requirements, ExecutionContextInterface $context) use ($builder): void {
                    $types = [];

                    foreach (is_array(value: $requirements) ? $requirements : $requirements->toArray() as $key => $requirement2) {
                        $types[$key] = $requirement2->getType();
                    }
                    foreach ($requirements as $requirement) {
                        if ($builder->getData() instanceof ConsultationStep && $requirement->isOptional()) {
                            $context->buildViolation(message: 'Consultation requirements cannot be optional.')->addViolation();
                        }
                        if ($requirement->isUsageName()) {
                            $parentType = Requirement::USAGE_FIRSTNAME === $requirement->getType() ? Requirement::FIRSTNAME : Requirement::LASTNAME;
                            if (!\in_array(needle: $parentType, haystack: $types, strict: true)) {
                                $context->buildViolation(message: 'admin.requirements.usual-name-needs-legal-name')->addViolation();
                            }
                        }
                    }
                })],
            ])
        ;
        if ($builder->getData() instanceof ParticipativeStepInterface || $builder->getData() instanceof OtherStep) {
            $builder->add(child: 'timeless');
        }
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => AbstractStep::class,
        ]);
    }
}
