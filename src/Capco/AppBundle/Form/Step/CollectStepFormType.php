<?php

namespace Capco\AppBundle\Form\Step;

use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\CollectStep;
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

class CollectStepFormType extends AbstractStepFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder
            ->add(child: 'votesHelpText')
            ->add(child: 'private')
            ->add(child: 'voteType')
            ->add(child: 'budget')
            ->add(child: 'votesMin')
            ->add(child: 'votesLimit')
            ->add(child: 'votesRanking')
            ->add(child: 'sendVoteConfirmationEmail')
            ->add(child: 'voteThreshold')
            ->add(child: 'proposalForm')
            ->add(child: 'statuses', type: OrderedCollectionType::class, options: [
                'entry_type' => StatusFormType::class,
                'on_update' => static function (Status $itemFromDb, Status $itemFromUser) {
                    $itemFromDb
                        ->setName(name: $itemFromUser->getName())
                        ->setColor(color: $itemFromUser->getColor())
                    ;
                },
            ])
            ->add(child: 'secretBallot')
            ->add(child: 'publishedVoteDate', type: DateTimeType::class, options: [
                'widget' => 'single_text',
            ])
            ->add(child: 'defaultSort')
            ->add(child: 'defaultStatus')
            ->add(child: 'allowAuthorsToAddNews')
            ->add(child: 'mainView', type: ChoiceType::class, options: [
                'choices' => ViewConfiguration::ALL,
            ])
            ->add(child: 'mapShownByDefault')
            ->add(child: 'proposalArchivedTime')
            ->add(child: 'proposalArchivedUnitTime')
            ->add(child: 'isCollectByEmailEnabled')
            ->add(child: 'isVocalContributionEnabled')
            ->add(child: 'isProposalModerationEnabled')
            ->add(child: 'actionButtonLabel', type: TextType::class, options: ['data' => ActionButtonLabel::VOTE])
            ->add(child: 'voteButtonIcon', type: TextType::class, options: ['data' => VoteButtonIcon::THUMB_UP])
            ->add(child: 'preventProposalEdit')
            ->add(child: 'preventProposalDelete')
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => CollectStep::class,
        ]);
    }
}
