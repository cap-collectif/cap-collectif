<?php

namespace Capco\AppBundle\Form\Step;

use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ActionButtonLabel;
use Capco\AppBundle\Enum\ViewConfiguration;
use Capco\AppBundle\Enum\VoteButtonIcon;
use Capco\AppBundle\Form\StatusFormType;
use Capco\AppBundle\Form\Type\OrderedCollectionType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SelectionStepFormType extends AbstractStepFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm($builder, $options);
        $builder
            ->add('votesHelpText')
            ->add('voteType')
            ->add('budget')
            ->add('allowingProgressSteps')
            ->add('votesMin')
            ->add('votesLimit')
            ->add('votesRanking')
            ->add('sendVoteConfirmationEmail')
            ->add('voteThreshold')
            ->add('statuses', OrderedCollectionType::class, [
                'entry_type' => StatusFormType::class,
                'on_update' => static function (Status $itemFromDb, Status $itemFromUser) {
                    $itemFromDb
                        ->setName($itemFromUser->getName())
                        ->setColor($itemFromUser->getColor())
                    ;
                },
            ])
            ->add('secretBallot')
            ->add('publishedVoteDate', DateTimeType::class, [
                'widget' => 'single_text',
            ])
            ->add('defaultStatus')
            ->add('defaultSort')
            ->add('allowAuthorsToAddNews')
            ->add('mainView', ChoiceType::class, [
                'choices' => ViewConfiguration::ALL,
            ])
            ->add('proposalArchivedTime')
            ->add('proposalArchivedUnitTime')
            ->add('actionButtonLabel', TextType::class, ['data' => ActionButtonLabel::VOTE])
            ->add('voteButtonIcon', TextType::class, ['data' => VoteButtonIcon::THUMB_UP])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'csrf_protection' => false,
            'data_class' => SelectionStep::class,
        ]);
    }
}
