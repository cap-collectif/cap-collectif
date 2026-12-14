<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\DBAL\Enum\ProposalRevisionStateType;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\Entity\ProposalSocialNetworks;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Form\ProposalAdminType;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalLikersDataLoader;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Mutation\ProposalMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalAccessResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Service\ProposalWorkflowAuthentication;
use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Cache\Cache;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use PhpSpec\ObjectBehavior;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormFactory;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;

class ProposalMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        LoggerInterface $logger,
        GlobalIdResolver $globalidResolver,
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory,
        ProposalFormRepository $proposalFormRepository,
        RedisStorageHelper $redisStorageHelper,
        ProposalFormProposalsDataLoader $proposalFormProposalsDataLoader,
        Indexer $indexer,
        Manager $toggleManager,
        ResponsesFormatter $responsesFormatter,
        ProposalRepository $proposalRepository,
        Publisher $publisher,
        AuthorizationCheckerInterface $authorizationChecker,
        ProposalLikersDataLoader $proposalLikersDataLoader,
        ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        ViewerIsMeetingRequirementsResolver $viewerIsMeetingRequirementsResolver,
        ParticipantHelper $participantHelper,
        ParticipantRepository $participantRepository,
        ProjectParticipantsTotalCountCacheHandler $participantsTotalCountCacheHandler,
        TokenGeneratorInterface $tokenGenerator,
        ProposalAccessResolver $proposalAccessResolver,
        ParticipantAuthentication $participantAuthentication,
        ProposalWorkflowAuthentication $workflowAuthentication,
        MessageBusInterface $messageBus,
    ) {
        $this->beConstructedWith(
            $logger,
            $globalidResolver,
            $em,
            $formFactory,
            $proposalFormRepository,
            $redisStorageHelper,
            $proposalFormProposalsDataLoader,
            $indexer,
            $toggleManager,
            $responsesFormatter,
            $proposalRepository,
            $publisher,
            $authorizationChecker,
            $proposalLikersDataLoader,
            $participantIsMeetingRequirementsResolver,
            $viewerIsMeetingRequirementsResolver,
            $participantHelper,
            $participantRepository,
            $participantsTotalCountCacheHandler,
            $tokenGenerator,
            $proposalAccessResolver,
            $participantAuthentication,
            $workflowAuthentication,
            $messageBus
        );
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(ProposalMutation::class);
    }

    public function it_published_a_proposal_draft(
        Argument $input,
        User $author,
        EntityManagerInterface $em,
        FormFactory $formFactory,
        Proposal $proposal,
        Form $form,
        Indexer $indexer,
        Publisher $publisher,
        ProposalForm $proposalForm,
        Container $container,
        GlobalIdResolver $globalidResolver,
        Manager $toggleManager,
        ProposalSocialNetworks $proposalSocialNetworks,
        Cache $cacheDriver,
        Configuration $configuration,
        ProposalRepository $proposalRepository,
        CollectStep $step,
        ProposalAccessResolver $proposalAccessResolver,
        $wasDraft = true,
    ) {
        $this->setContainer($container);

        $values = [];
        $values['id'] = GlobalId::toGlobalId('Proposal', 'proposal21');
        $values['draft'] = false;
        $values['title'] = 'new title';
        $values['author'] = 'VXNlcix1c2VyNTAx';
        $user = $author;
        $toggleManager->isActive(Manager::proposal_revisions)->willReturn(false);

        $proposalAccessResolver->__invoke($proposal, \Prophecy\Argument::type(Argument::class), $user)->willreturn([
            'canEdit' => true,
        ]);

        $author->getId()->willReturn('userSpyl');
        $author->getUsername()->willReturn('aUser');
        $author->isEmailConfirmed()->willReturn(true);
        $author->isAdmin()->willReturn(false);
        $author->isConsentInternalCommunication()->willReturn(false);
        $proposalForm->getStep()->willReturn($step);

        $proposalRepository->getProposalCountByStepAndContributor($step, $author)->willReturn(1);

        $this->getMockedGraphQLArgumentFormatted($input);
        $input->getArrayCopy()->willReturn($values);

        $proposal->getId()->willReturn('proposal21');
        $proposal->isDraft()->willReturn(true);
        $proposal->getModeratedAt()->willReturn(null);
        $proposal->isWaitingForPriorModeration()->willReturn(false);
        $proposal->requiresPriorModeration()->willReturn(false);
        $step->isProposalModerationEnabled()->willReturn(false);
        $em->refresh($step, LockMode::PESSIMISTIC_WRITE)->shouldBeCalled();
        $proposal->setRequiresPriorModeration(requiresPriorModeration: false)->shouldBeCalled();
        $em->transactional(func: \Prophecy\Argument::type(type: 'callable'))->will(static fn ($args) => $args[0]());
        $proposal->getAuthor()->willReturn($author);
        $proposal->getPublishedAt()->willReturn(null);
        $proposal->isTrashed()->willReturn(false);
        $proposal->getTitle()->willReturn('Proposal in draft');
        $proposal->isInRevision()->willReturn(false);
        $proposal->canContribute($user)->willReturn(true);
        $proposal->setUpdateAuthor($author)->shouldBeCalled();
        $proposal->getUpdateAuthor()->willReturn($author);
        $proposal->getRevisions()->willReturn(new ArrayCollection());
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getLastModifiedAt()->willReturn(new \DateTime());
        $proposal->viewerIsAdminOrOwner($author)->willReturn(false);

        $proposalForm->isUsingFacebook()->willReturn(false);
        $proposalForm->isUsingInstagram()->willReturn(false);
        $proposalForm->isUsingWebPage()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(false);
        $proposalForm->isUsingYoutube()->willReturn(false);
        $proposalForm->isUsingLinkedIn()->willReturn(false);

        $proposalSocialNetworks->getProposal()->willReturn($proposal);
        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);

        $globalidResolver->resolve($values['id'], $user)->willReturn($proposal);

        $proposal->getStep()->willReturn($step);
        $step->getPreventProposalEdit()->willReturn(false);

        // we set the proposal as non draft
        $proposal
            ->setProposalSocialNetworks(\Prophecy\Argument::type(ProposalSocialNetworks::class))
            ->shouldBeCalled()
        ;
        $proposal->setDraft(false)->shouldBeCalled();
        $proposal->setPublishedAt(\Prophecy\Argument::type(\DateTime::class))->shouldBeCalled();

        $formFactory
            ->create(ProposalAdminType::class, $proposal, [
                'proposalForm' => $proposalForm,
                'validation_groups' => ['Default'],
                'proposalHasParticipant' => false,
            ])
            ->willReturn($form)
        ;

        $form
            ->submit(
                [
                    'title' => 'new title',
                ],
                false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);
        $proposal->setUpdatedAt(\Prophecy\Argument::type(\DateTime::class))->shouldBeCalled();

        $form->remove('author')->shouldBeCalled();
        $form->remove('participant')->shouldBeCalled();

        $em->flush()->shouldBeCalled();

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);

        $slug = 'abc';
        $proposal->getSlug()->willReturn($slug);
        $cacheDriver->delete(ProposalRepository::getOneBySlugCacheKey($slug));

        $indexer
            ->index(ClassUtils::getClass($proposal->getWrappedObject()), 'proposal21')
            ->shouldBeCalled()
        ;
        $indexer->finishBulk()->shouldBeCalled();

        $this->changeContent($input, $user)->shouldBe(['proposal' => $proposal, 'shouldTriggerWorkflow' => true, 'participantAuthenticationRequired' => false]);
    }

    public function it_change_content_from_revision_as_role_user(
        Argument $input,
        User $author,
        User $admin,
        EntityManagerInterface $em,
        FormFactory $formFactory,
        Proposal $proposal,
        Form $form,
        Indexer $indexer,
        Publisher $publisher,
        ProposalForm $proposalForm,
        Container $container,
        GlobalIdResolver $globalidResolver,
        ProposalRevision $proposalRevision1,
        ProposalRevision $proposalRevision2,
        ProposalRevision $proposalRevision3,
        ProposalRevision $proposalRevision4,
        ProposalSocialNetworks $proposalSocialNetworks,
        Manager $toggleManager,
        Cache $cacheDriver,
        Configuration $configuration,
        ProposalRepository $proposalRepository,
        CollectStep $step,
        ProposalAccessResolver $proposalAccessResolver,
        $wasDraft = false,
    ) {
        $this->setContainer($container);

        $values = [];
        $values['id'] = GlobalId::toGlobalId('Proposal', 'proposal10');
        $values['draft'] = false;
        $values['title'] = 'new title';
        $values['author'] = 'VXNlcix1c2VyNTAx';

        $user = $author;
        $proposalAccessResolver->__invoke($proposal, \Prophecy\Argument::type(Argument::class), $user)->willreturn([
            'canEdit' => true,
        ]);

        $toggleManager->isActive(Manager::proposal_revisions)->willReturn(false);
        $author->getId()->willReturn('userSpyl');
        $author->getUsername()->willReturn('aUser');
        $author->isEmailConfirmed()->willReturn(true);
        $author->isAdmin()->willReturn(false);
        $author->isConsentInternalCommunication()->willReturn(true);
        $proposalRepository->getProposalCountByStepAndContributor($step, $author)->willReturn(1);
        $proposalForm->getStep()->willReturn($step);

        $admin->getId()->willReturn('userMaxime');
        $admin->getUsername()->willReturn('aUser');
        $admin->isEmailConfirmed()->willReturn(true);
        $admin->isAdmin()->willReturn(true);

        $this->getMockedGraphQLArgumentFormatted($input);
        $input->getArrayCopy()->willReturn($values);

        $now = new \DateTime();
        $proposalRevision1->getAuthor()->willReturn($admin);
        $proposalRevision1->getCreatedAt()->willReturn($now->modify('- 6 days'));
        $proposalRevision1->getExpiresAt()->willReturn($now->modify('+ 6 days'));
        $proposalRevision1->getReason()->willReturn('Ugly description');
        $proposalRevision1->getState()->willReturn(ProposalRevisionStateType::PENDING);
        $proposalRevision1->getProposal()->willReturn($proposal);
        $proposalRevision2->getAuthor()->willReturn($admin);
        $proposalRevision2->getCreatedAt()->willReturn($now->modify('- 10 days'));
        $proposalRevision2->getExpiresAt()->willReturn($now->modify('- 3 days'));
        $proposalRevision2->getReason()->willReturn('Revision expired');
        $proposalRevision2->getState()->willReturn(ProposalRevisionStateType::PENDING);
        $proposalRevision2->getProposal()->willReturn($proposal);
        $proposalRevision3->getAuthor()->willReturn($admin);
        $proposalRevision3->getCreatedAt()->willReturn($now->modify('- 10 days'));
        $proposalRevision3->getExpiresAt()->willReturn($now->modify('+ 3 days'));
        $proposalRevision3->getReason()->willReturn('Revision pending not expired');
        $proposalRevision3->getState()->willReturn(ProposalRevisionStateType::PENDING);
        $proposalRevision3->getProposal()->willReturn($proposal);
        $proposalRevision4->getAuthor()->willReturn($admin);
        $proposalRevision4->getCreatedAt()->willReturn($now->modify('- 10 days'));
        $proposalRevision4->getExpiresAt()->willReturn($now->modify('- 1 days'));
        $proposalRevision4->getReason()->willReturn('Revision revised');
        $proposalRevision4->getState()->willReturn(ProposalRevisionStateType::REVISED);
        $proposalRevision4->getProposal()->willReturn($proposal);

        $proposalRevisions = new ArrayCollection([
            $proposalRevision1,
            $proposalRevision2,
            $proposalRevision3,
            $proposalRevision4,
        ]);
        $proposal->getRevisions()->willReturn($proposalRevisions);

        $proposal->getId()->willReturn('proposal10');
        $proposal->isDraft()->willReturn(true);
        $proposal->getModeratedAt()->willReturn(null);
        $proposal->isWaitingForPriorModeration()->willReturn(false);
        $proposal->requiresPriorModeration()->willReturn(false);
        $step->isProposalModerationEnabled()->willReturn(false);
        $em->refresh($step, LockMode::PESSIMISTIC_WRITE)->shouldBeCalled();
        $proposal->setRequiresPriorModeration(requiresPriorModeration: false)->shouldBeCalled();
        $em->transactional(func: \Prophecy\Argument::type(type: 'callable'))->will(static fn ($args) => $args[0]());
        $proposal->getAuthor()->willReturn($author);
        $proposal->getPublishedAt()->willReturn(null);
        $proposal->isTrashed()->willReturn(false);
        $proposal->getTitle()->willReturn('Proposal in draft');
        $proposal->isInRevision()->willReturn(true);
        $proposal->canContribute($user)->willReturn(true);
        $proposal->setUpdateAuthor($author)->shouldBeCalled();
        $proposal->getUpdateAuthor()->willReturn($author);
        $proposal->getRevisions()->willReturn(new ArrayCollection());
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getLastModifiedAt()->willReturn(new \DateTime());
        $proposal->viewerIsAdminOrOwner($author)->willReturn(false);

        $proposal->getStep()->willReturn($step);
        $step->getPreventProposalEdit()->willReturn(false);

        $proposalForm->isUsingFacebook()->willReturn(false);
        $proposalForm->isUsingInstagram()->willReturn(false);
        $proposalForm->isUsingWebPage()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(false);
        $proposalForm->isUsingYoutube()->willReturn(false);
        $proposalForm->isUsingLinkedIn()->willReturn(false);

        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);
        $proposalSocialNetworks->getProposal()->willReturn($proposal);
        $proposal
            ->setProposalSocialNetworks(\Prophecy\Argument::type(ProposalSocialNetworks::class))
            ->shouldBeCalled()
        ;

        $globalidResolver->resolve($values['id'], $user)->willReturn($proposal);

        // we set the proposal as non draft
        $proposal->setDraft(false)->shouldBeCalled();
        $proposal->setPublishedAt(\Prophecy\Argument::type(\DateTime::class))->shouldBeCalled();

        $container->get(Indexer::class)->willReturn($indexer);
        $container->get('swarrot.publisher')->willReturn($publisher);

        $formFactory
            ->create(ProposalAdminType::class, $proposal, [
                'proposalForm' => $proposalForm,
                'validation_groups' => ['Default'],
                'proposalHasParticipant' => false,
            ])
            ->willReturn($form)
        ;

        $form
            ->submit(
                [
                    'title' => 'new title',
                ],
                false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);
        $proposal->setUpdatedAt(\Prophecy\Argument::type(\DateTime::class))->shouldBeCalled();

        $form->remove('author')->shouldBeCalled();
        $form->remove('participant')->shouldBeCalled();

        $em->flush()->shouldBeCalled();

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);

        $slug = 'abc';
        $proposal->getSlug()->willReturn($slug);
        $cacheDriver->delete(ProposalRepository::getOneBySlugCacheKey($slug));

        $indexer
            ->index(ClassUtils::getClass($proposal->getWrappedObject()), 'proposal10')
            ->shouldBeCalled()
        ;
        $indexer->finishBulk()->shouldBeCalled();

        $this->changeContent($input, $user)->shouldBe(['proposal' => $proposal, 'shouldTriggerWorkflow' => false, 'participantAuthenticationRequired' => false]);
    }

    public function it_change_content_as_project_owner(
        Argument $input,
        User $proposalAuthor,
        User $owner,
        EntityManagerInterface $em,
        FormFactory $formFactory,
        Proposal $proposal,
        Form $form,
        Indexer $indexer,
        Publisher $publisher,
        ProposalForm $proposalForm,
        Container $container,
        GlobalIdResolver $globalidResolver,
        ProposalSocialNetworks $proposalSocialNetworks,
        Manager $toggleManager,
        Cache $cacheDriver,
        Configuration $configuration,
        CollectStep $step,
        ProposalAccessResolver $proposalAccessResolver,
        ProposalRepository $proposalRepository,
    ) {
        $this->setContainer($container);

        $values = [];
        $values['id'] = GlobalId::toGlobalId('Proposal', 'proposal10');
        $values['draft'] = false;
        $values['title'] = 'new title';
        $toggleManager->isActive(Manager::proposal_revisions)->willReturn(false);
        $proposalAuthor->getId()->willReturn('userSpyl');
        $proposalAuthor->getUsername()->willReturn('aUser');
        $proposalAuthor->isEmailConfirmed()->willReturn(true);
        $proposalAuthor->isAdmin()->willReturn(false);

        $proposalAccessResolver->__invoke($proposal, \Prophecy\Argument::type(Argument::class), $owner)->willreturn([
            'canEdit' => true,
        ]);

        $owner->getId()->willReturn('userThéo');
        $owner->getUsername()->willReturn('aUser');
        $owner->isEmailConfirmed()->willReturn(true);
        $owner->isConsentInternalCommunication()->willReturn(false);
        $owner
            ->isAdmin()
            ->shouldBeCalled()
            ->willReturn(false)
        ;

        $proposalRepository->getProposalCountByStepAndContributor($step, $owner)->willReturn(3);
        $proposalForm->getStep()->willReturn($step);
        $this->getMockedGraphQLArgumentFormatted($input);
        $input->getArrayCopy()->willReturn($values);

        $proposal->getId()->willReturn('proposal10');
        $proposal->isDraft()->willReturn(false);
        $proposal->getAuthor()->willReturn($proposalAuthor);
        $proposal->getPublishedAt()->willReturn(new \DateTime());
        $proposal->isTrashed()->willReturn(false);
        $proposal->getTitle()->willReturn('Proposal modified by admin');
        $proposal->isInRevision()->willReturn(false);
        $proposal->canContribute($owner)->willReturn(true);
        $proposal->setUpdateAuthor($owner)->shouldBeCalled();
        $proposal->getUpdateAuthor()->willReturn($owner);
        $proposal->getRevisions()->willReturn(new ArrayCollection());
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getLastModifiedAt()->willReturn(new \DateTime());
        $proposal->viewerIsAdminOrOwner($owner)->willReturn(true);

        $proposalForm->isUsingFacebook()->willReturn(false);
        $proposalForm->isUsingInstagram()->willReturn(false);
        $proposalForm->isUsingWebPage()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(false);
        $proposalForm->isUsingYoutube()->willReturn(false);
        $proposalForm->isUsingLinkedIn()->willReturn(false);

        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);
        $proposalSocialNetworks->getProposal()->willReturn($proposal);
        $proposal
            ->setProposalSocialNetworks(\Prophecy\Argument::type(ProposalSocialNetworks::class))
            ->shouldBeCalled()
        ;

        $proposal->getStep()->willReturn($step);
        $step->getPreventProposalEdit()->willReturn(false);

        $globalidResolver->resolve($values['id'], $owner)->willReturn($proposal);

        $formFactory
            ->create(ProposalAdminType::class, $proposal, [
                'proposalForm' => $proposalForm,
                'validation_groups' => ['Default'],
                'proposalHasParticipant' => false,
            ])
            ->willReturn($form)
        ;
        $publisher
            ->publish(
                CapcoAppBundleMessagesTypes::PROPOSAL_UPDATE,
                \Prophecy\Argument::type(Message::class)
            )
            ->shouldNotBeCalled()
        ;
        $form
            ->submit(
                [
                    'title' => 'new title',
                ],
                false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);
        $proposal->setUpdatedAt(\Prophecy\Argument::type(\DateTime::class))->shouldNotBeCalled();

        $form->remove('author')->shouldBeCalled();
        $form->remove('participant')->shouldBeCalled();

        $em->flush()->shouldBeCalled();

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);

        $slug = 'abc';
        $proposal->getSlug()->willReturn($slug);
        $cacheDriver->delete(ProposalRepository::getOneBySlugCacheKey($slug));

        $indexer
            ->index(ClassUtils::getClass($proposal->getWrappedObject()), 'proposal10')
            ->shouldBeCalled()
        ;
        $indexer->finishBulk()->shouldBeCalled();

        $this->changeContent($input, $owner)->shouldBe(['proposal' => $proposal, 'shouldTriggerWorkflow' => false, 'participantAuthenticationRequired' => false]);
    }

    public function it_change_content_as_role_admin(
        Argument $input,
        User $proposalAuthor,
        User $admin,
        EntityManagerInterface $em,
        FormFactory $formFactory,
        Proposal $proposal,
        Form $form,
        Indexer $indexer,
        Publisher $publisher,
        ProposalForm $proposalForm,
        Container $container,
        GlobalIdResolver $globalidResolver,
        ProposalSocialNetworks $proposalSocialNetworks,
        Manager $toggleManager,
        Cache $cacheDriver,
        Configuration $configuration,
        ProposalRepository $proposalRepository,
        CollectStep $step,
        ProposalAccessResolver $proposalAccessResolver,
    ) {
        $this->setContainer($container);

        $values = [];
        $values['id'] = GlobalId::toGlobalId('Proposal', 'proposal10');
        $values['draft'] = false;
        $values['title'] = 'new title';
        $container->get(Manager::class)->willReturn($toggleManager);
        $toggleManager->isActive(Manager::proposal_revisions)->willReturn(false);
        $proposalAuthor->getId()->willReturn('userSpyl');
        $proposalAuthor->getUsername()->willReturn('aUser');
        $proposalAuthor->isEmailConfirmed()->willReturn(true);
        $proposalAuthor->isAdmin()->willReturn(false);

        $proposalAccessResolver->__invoke($proposal, \Prophecy\Argument::type(Argument::class), $admin)->willreturn([
            'canEdit' => true,
        ]);

        $admin->getId()->willReturn('userMaxime');
        $admin->getUsername()->willReturn('aUser');
        $admin->isEmailConfirmed()->willReturn(true);
        $admin->isAdmin()->willReturn(true);
        $admin->isConsentInternalCommunication()->willReturn(false);

        $proposalRepository->getProposalCountByStepAndContributor($step, $admin)->willReturn(3);
        $proposalForm->getStep()->willReturn($step);

        $this->getMockedGraphQLArgumentFormatted($input);
        $input->getArrayCopy()->willReturn($values);

        $proposal->getId()->willReturn('proposal10');
        $proposal->isDraft()->willReturn(false);
        $proposal->getAuthor()->willReturn($proposalAuthor);
        $proposal->getPublishedAt()->willReturn(new \DateTime());
        $proposal->isTrashed()->willReturn(false);
        $proposal->getTitle()->willReturn('Proposal modified by admin');
        $proposal->isInRevision()->willReturn(false);
        $proposal->canContribute($admin)->willReturn(true);
        $proposal->setUpdateAuthor($admin)->shouldBeCalled();
        $proposal->getUpdateAuthor()->willReturn($admin);
        $proposal->getRevisions()->willReturn(new ArrayCollection());
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getLastModifiedAt()->willReturn(new \DateTime());
        $proposal->viewerIsAdminOrOwner($admin)->willReturn(true);

        $proposalForm->isUsingFacebook()->willReturn(false);
        $proposalForm->isUsingInstagram()->willReturn(false);
        $proposalForm->isUsingWebPage()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(false);
        $proposalForm->isUsingYoutube()->willReturn(false);
        $proposalForm->isUsingLinkedIn()->willReturn(false);

        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);
        $proposalSocialNetworks->getProposal()->willReturn($proposal);
        $proposal
            ->setProposalSocialNetworks(\Prophecy\Argument::type(ProposalSocialNetworks::class))
            ->shouldBeCalled()
        ;

        $proposal->getStep()->willReturn($step);
        $step->getPreventProposalEdit()->willReturn(false);

        $globalidResolver->resolve($values['id'], $admin)->willReturn($proposal);

        $formFactory
            ->create(ProposalAdminType::class, $proposal, [
                'proposalForm' => $proposalForm,
                'validation_groups' => ['Default'],
                'proposalHasParticipant' => false,
            ])
            ->willReturn($form)
        ;
        $publisher
            ->publish(
                CapcoAppBundleMessagesTypes::PROPOSAL_UPDATE,
                \Prophecy\Argument::type(Message::class)
            )
            ->shouldNotBeCalled()
        ;
        $form
            ->submit(
                [
                    'title' => 'new title',
                ],
                false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);
        $proposal->setUpdatedAt(\Prophecy\Argument::type(\DateTime::class))->shouldNotBeCalled();

        $form->remove('author')->shouldBeCalled();
        $form->remove('participant')->shouldBeCalled();

        $em->flush()->shouldBeCalled();

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);

        $slug = 'abc';
        $proposal->getSlug()->willReturn($slug);
        $cacheDriver->delete(ProposalRepository::getOneBySlugCacheKey($slug));

        $indexer
            ->index(ClassUtils::getClass($proposal->getWrappedObject()), 'proposal10')
            ->shouldBeCalled()
        ;
        $indexer->finishBulk()->shouldBeCalled();

        $this->changeContent($input, $admin)->shouldBe(['proposal' => $proposal, 'shouldTriggerWorkflow' => false, 'participantAuthenticationRequired' => false]);
    }

    public function it_hydrate_social_networks(
        Proposal $proposal,
        ProposalForm $proposalForm,
        ProposalSocialNetworks $proposalSocialNetworks
    ) {
        $create = false;
        $values = [];

        $proposalSocialNetworks->getWebPageUrl()->willReturn('test');
        $proposalForm->isUsingWebPage()->willReturn(true);
        $proposalForm->isUsingFacebook()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(true);
        $proposalForm->isUsingInstagram()->willReturn(true);
        $proposalForm->isUsingLinkedIn()->willReturn(true);
        $proposalForm->isUsingYoutube()->willReturn(true);
        $proposalSocialNetworks->getProposal()->willReturn($proposal);
        $values['otherField'] = 'value';
        $values['webPageUrl'] = null;
        $values['facebookUrl'] = 'https://facebook.com/user';
        $values['twitterUrl'] = 'https://twitter.com/user';
        $values['instagramUrl'] = 'https://instagram.com/user';
        $values['linkedInUrl'] = 'https://linkedin.com/user';
        $values['youtubeUrl'] = 'https://youtube.com/user';

        $proposal->getProposalSocialNetworks()->willReturn(null);
        $proposal->setProposalSocialNetworks(\Prophecy\Argument::any())->willReturn($proposal);
        $this::hydrateSocialNetworks($values, $proposal, $proposalForm, $create)->shouldReturn([
            'otherField' => 'value',
        ]);

        $proposalSocialNetworks->setWebPageUrl(null)->shouldBeCalled();
        $proposalSocialNetworks->setFacebookUrl('https://facebook.com/user')->shouldNotBeCalled();
        $proposalSocialNetworks->setTwitterUrl($values['twitterUrl'])->shouldBeCalled();
        $proposalSocialNetworks->setInstagramUrl($values['instagramUrl'])->shouldBeCalled();
        $proposalSocialNetworks->setLinkedInUrl($values['linkedInUrl'])->shouldBeCalled();
        $proposalSocialNetworks->setYoutubeUrl($values['youtubeUrl'])->shouldBeCalled();

        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);
        $this::hydrateSocialNetworks($values, $proposal, $proposalForm, $create)->shouldReturn([
            'otherField' => 'value',
        ]);
    }
}
