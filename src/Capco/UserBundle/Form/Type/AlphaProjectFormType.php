<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\ProjectHeaderType;
use Capco\AppBundle\Enum\StepDisplayType;
use Capco\AppBundle\Form\Persister\GlobalDistrictsPersister;
use Capco\AppBundle\Form\Subscriber\GlobalDistrictsFieldSubscriber;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class AlphaProjectFormType extends AbstractType
{
    public function __construct(
        private readonly GlobalDistrictsPersister $persister
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'title', type: PurifiedTextType::class, options: [
                'required' => true,
                'purify_html' => true,
                'strip_tags' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'restrictedViewerGroups', type: EntityType::class, options: [
                'class' => Group::class,
                'multiple' => true,
            ])
            ->add(child: 'projectType')
            ->add(child: 'cover')
            ->add(child: 'video')
            ->add(child: 'headerType', type: ChoiceType::class, options: [
                'choices' => ProjectHeaderType::getAvailableTypes(),
                'preferred_choices' => ProjectHeaderType::FULL_WIDTH,
                'empty_data' => ProjectHeaderType::FULL_WIDTH,
                'required' => false,
            ])
            ->add(child: 'stepDisplayType', type: ChoiceType::class, options: [
                'choices' => StepDisplayType::getAvailableTypes(),
                'preferred_choices' => StepDisplayType::NUMBERED_LIST,
                'empty_data' => StepDisplayType::NUMBERED_LIST,
                'required' => false,
            ])
            ->add(child: 'coverFilterOpacityPercent', type: NumberType::class, options: [
                'required' => false,
                'empty_data' => (string) Project::DEFAULT_COVER_FILTER_OPACITY,
                'attr' => [
                    'min' => 0,
                    'max' => 100,
                ],
            ])
            ->add(child: 'districts', type: EntityType::class, options: [
                'class' => GlobalDistrict::class,
                'multiple' => true,
                'required' => true,
                'mapped' => false,
            ])
            ->add(child: 'themes', type: EntityType::class, options: [
                'class' => Theme::class,
                'multiple' => true,
                'choice_label' => 'id',
            ])
            ->add(child: 'locale', type: EntityType::class, options: [
                'required' => false,
                'class' => Locale::class,
            ])
            ->add(child: 'metaDescription')
            ->add(child: 'isExternal')
            ->add(child: 'publishedAt', type: DateTimeType::class, options: [
                'required' => true,
                'widget' => 'single_text',
            ])
            ->add(child: 'visibility')
            ->add(child: 'opinionCanBeFollowed')
            ->add(child: 'archived', type: CheckboxType::class)
            ->add(child: 'address', type: TextType::class)
            ->add(child: 'customCode', type: TextType::class)
            ->add(child: 'isProposalStepSplitViewEnabled')
        ;

        $builder->addEventSubscriber(subscriber: new GlobalDistrictsFieldSubscriber(persister: $this->persister));

        $builder->addEventListener(eventName: FormEvents::PRE_SUBMIT, listener: function (FormEvent $event) {
            $form = $event->getForm();
            $project = $event->getData();
            if ($project && $project['isExternal']) {
                $form
                    ->add(child: 'externalLink', type: UrlType::class, options: [
                        'required' => true,
                        'constraints' => [new NotBlank()],
                    ])
                    ->add(child: 'externalParticipantsCount')
                    ->add(child: 'externalContributionsCount')
                    ->add(child: 'externalVotesCount')
                ;
            } else {
                $form->add(child: 'externalLink', type: UrlType::class, options: [
                    'required' => false,
                ]);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Project::class,
            'csrf_protection' => false,
        ]);
    }
}
