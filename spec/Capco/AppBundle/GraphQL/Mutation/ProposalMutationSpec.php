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
use Capco\AppBundle\Form\ProposalType;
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
use Capco\AppBundle\Security\ProposalVoter;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Service\ProposalWorkflowAuthentication;
use Capco\AppBundle\Toggle\Manager;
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
        AuthorizationCheckerInterface $authorizationChecker,
        $wasDraft = true,
    ) {
        $input = new Argument();
        $this->setContainer($container);

        $values = [];
        $values['id'] = GlobalId::toGlobalId(type: 'Proposal', id: 'proposal21');
        $values['draft'] = false;
        // Legacy form defaults must be filtered before binding an author's edit.
        $values['estimation'] = null;
        $values['likers'] = [];
        $values['title'] = 'new title';
        $values['author'] = 'VXNlcix1c2VyNTAx';
        $user = $author;
        $toggleManager->isActive(name: Manager::proposal_revisions)->willReturn(false);
        $authorizationChecker->isGranted(attribute: ProposalVoter::CHANGE_PROPOSAL_NOTATION, subject: $proposal)->willReturn(false);

        $proposalAccessResolver->__invoke(proposal: $proposal, args: \Prophecy\Argument::type(type: Argument::class), viewer: $user)->willreturn([
            'canEdit' => true,
        ]);

        $author->getId()->willReturn('userSpyl');
        $author->getUsername()->willReturn('aUser');
        $author->isEmailConfirmed()->willReturn(true);
        $author->isAdmin()->willReturn(false);
        $author->isConsentInternalCommunication()->willReturn(false);
        $proposalForm->getStep()->willReturn($step);

        $proposalRepository->getProposalCountByStepAndContributor(step: $step, contributor: $author)->willReturn(1);
        $input->exchangeArray(array: $values);

        $proposal->getId()->willReturn('proposal21');
        $proposal->isDraft()->willReturn(true);
        $step->isOpen()->willReturn(true);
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
        $proposal->canContribute(viewer: $user)->willReturn(true);
        $proposal->setUpdateAuthor(updateAuthor: $author)->shouldBeCalled();
        $proposal->getUpdateAuthor()->willReturn($author);
        $proposal->getRevisions()->willReturn(new ArrayCollection());
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getLastModifiedAt()->willReturn(new \DateTime());
        $proposal->viewerIsAdminOrOwner(viewer: $author)->willReturn(false);

        $proposalForm->isUsingFacebook()->willReturn(false);
        $proposalForm->isUsingInstagram()->willReturn(false);
        $proposalForm->isUsingWebPage()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(false);
        $proposalForm->isUsingYoutube()->willReturn(false);
        $proposalForm->isUsingLinkedIn()->willReturn(false);

        $proposalSocialNetworks->getProposal()->willReturn($proposal);
        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);

        $globalidResolver->resolve(uuidOrGlobalId: $values['id'], userOrAnon: $user)->willReturn($proposal);

        $proposal->getStep()->willReturn($step);
        $step->getPreventProposalEdit()->willReturn(false);

        // we set the proposal as non draft
        $proposal
            ->setProposalSocialNetworks(proposalSocialNetworks: \Prophecy\Argument::type(type: ProposalSocialNetworks::class))
            ->shouldBeCalled()
        ;
        $proposal->setDraft(draft: false)->shouldBeCalled();
        $proposal->setPublishedAt(publishedAt: \Prophecy\Argument::type(type: \DateTime::class))->shouldBeCalled();

        $formFactory
            ->create(type: ProposalType::class, data: $proposal, options: [
                'proposalForm' => $proposalForm,
                'validation_groups' => ['Default'],
            ])
            ->willReturn($form)
        ;

        $form
            ->submit(
                submittedData: [
                    'title' => 'new title',
                ],
                clearMissing: false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);
        $proposal->setUpdatedAt(updatedAt: \Prophecy\Argument::type(type: \DateTime::class))->shouldBeCalled();

        $form->remove(name: 'author')->shouldBeCalled();
        $form->remove(name: 'participant')->shouldBeCalled();

        $em->flush()->shouldBeCalled();

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);

        $slug = 'abc';
        $proposal->getSlug()->willReturn($slug);
        $cacheDriver->delete(id: ProposalRepository::getOneBySlugCacheKey(id: $slug));

        $indexer
            ->index(entityFQN: ClassUtils::getClass(object: $proposal->getWrappedObject()), identifier: 'proposal21')
            ->shouldBeCalled()
        ;
        $indexer->finishBulk()->shouldBeCalled();
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $this->changeContent($input, $user)->shouldBe(['proposal' => $proposal, 'shouldTriggerWorkflow' => true, 'participantAuthenticationRequired' => false]);
    }

    public function it_change_content_from_revision_as_role_user(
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
        AuthorizationCheckerInterface $authorizationChecker,
        $wasDraft = false,
    ) {
        $input = new Argument();
        $this->setContainer($container);

        $values = [];
        $values['id'] = GlobalId::toGlobalId(type: 'Proposal', id: 'proposal10');
        $values['draft'] = false;
        $values['title'] = 'new title';
        $values['author'] = 'VXNlcix1c2VyNTAx';

        $user = $author;
        $authorizationChecker->isGranted(attribute: ProposalVoter::CHANGE_PROPOSAL_NOTATION, subject: $proposal)->willReturn(false);
        $proposalAccessResolver->__invoke(proposal: $proposal, args: \Prophecy\Argument::type(type: Argument::class), viewer: $user)->willreturn([
            'canEdit' => true,
        ]);

        $toggleManager->isActive(name: Manager::proposal_revisions)->willReturn(false);
        $author->getId()->willReturn('userSpyl');
        $author->getUsername()->willReturn('aUser');
        $author->isEmailConfirmed()->willReturn(true);
        $author->isAdmin()->willReturn(false);
        $author->isConsentInternalCommunication()->willReturn(true);
        $proposalRepository->getProposalCountByStepAndContributor(step: $step, contributor: $author)->willReturn(1);
        $proposalForm->getStep()->willReturn($step);

        $admin->getId()->willReturn('userMaxime');
        $admin->getUsername()->willReturn('aUser');
        $admin->isEmailConfirmed()->willReturn(true);
        $admin->isAdmin()->willReturn(true);
        $input->exchangeArray(array: $values);

        $now = new \DateTime();
        $proposalRevision1->getAuthor()->willReturn($admin);
        $proposalRevision1->getCreatedAt()->willReturn($now->modify(modifier: '- 6 days'));
        $proposalRevision1->getExpiresAt()->willReturn($now->modify(modifier: '+ 6 days'));
        $proposalRevision1->getReason()->willReturn('Ugly description');
        $proposalRevision1->getState()->willReturn(ProposalRevisionStateType::PENDING);
        $proposalRevision1->getProposal()->willReturn($proposal);
        $proposalRevision2->getAuthor()->willReturn($admin);
        $proposalRevision2->getCreatedAt()->willReturn($now->modify(modifier: '- 10 days'));
        $proposalRevision2->getExpiresAt()->willReturn($now->modify(modifier: '- 3 days'));
        $proposalRevision2->getReason()->willReturn('Revision expired');
        $proposalRevision2->getState()->willReturn(ProposalRevisionStateType::PENDING);
        $proposalRevision2->getProposal()->willReturn($proposal);
        $proposalRevision3->getAuthor()->willReturn($admin);
        $proposalRevision3->getCreatedAt()->willReturn($now->modify(modifier: '- 10 days'));
        $proposalRevision3->getExpiresAt()->willReturn($now->modify(modifier: '+ 3 days'));
        $proposalRevision3->getReason()->willReturn('Revision pending not expired');
        $proposalRevision3->getState()->willReturn(ProposalRevisionStateType::PENDING);
        $proposalRevision3->getProposal()->willReturn($proposal);
        $proposalRevision4->getAuthor()->willReturn($admin);
        $proposalRevision4->getCreatedAt()->willReturn($now->modify(modifier: '- 10 days'));
        $proposalRevision4->getExpiresAt()->willReturn($now->modify(modifier: '- 1 days'));
        $proposalRevision4->getReason()->willReturn('Revision revised');
        $proposalRevision4->getState()->willReturn(ProposalRevisionStateType::REVISED);
        $proposalRevision4->getProposal()->willReturn($proposal);

        $proposalRevisions = new ArrayCollection(elements: [
            $proposalRevision1,
            $proposalRevision2,
            $proposalRevision3,
            $proposalRevision4,
        ]);
        $proposal->getRevisions()->willReturn($proposalRevisions);

        $proposal->getId()->willReturn('proposal10');
        $proposal->isDraft()->willReturn(true);
        $step->isOpen()->willReturn(true);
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
        $proposal->canContribute(viewer: $user)->willReturn(true);
        $proposal->setUpdateAuthor(updateAuthor: $author)->shouldBeCalled();
        $proposal->getUpdateAuthor()->willReturn($author);
        $proposal->getRevisions()->willReturn(new ArrayCollection());
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getLastModifiedAt()->willReturn(new \DateTime());
        $proposal->viewerIsAdminOrOwner(viewer: $author)->willReturn(false);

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
            ->setProposalSocialNetworks(proposalSocialNetworks: \Prophecy\Argument::type(type: ProposalSocialNetworks::class))
            ->shouldBeCalled()
        ;

        $globalidResolver->resolve(uuidOrGlobalId: $values['id'], userOrAnon: $user)->willReturn($proposal);

        // we set the proposal as non draft
        $proposal->setDraft(draft: false)->shouldBeCalled();
        $proposal->setPublishedAt(publishedAt: \Prophecy\Argument::type(type: \DateTime::class))->shouldBeCalled();

        $container->get(id: Indexer::class)->willReturn($indexer);
        $container->get(id: 'swarrot.publisher')->willReturn($publisher);

        $formFactory
            ->create(type: ProposalType::class, data: $proposal, options: [
                'proposalForm' => $proposalForm,
                'validation_groups' => ['Default'],
            ])
            ->willReturn($form)
        ;

        $form
            ->submit(
                submittedData: [
                    'title' => 'new title',
                ],
                clearMissing: false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);
        $proposal->setUpdatedAt(updatedAt: \Prophecy\Argument::type(type: \DateTime::class))->shouldBeCalled();

        $form->remove(name: 'author')->shouldBeCalled();
        $form->remove(name: 'participant')->shouldBeCalled();

        $em->flush()->shouldBeCalled();

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);

        $slug = 'abc';
        $proposal->getSlug()->willReturn($slug);
        $cacheDriver->delete(id: ProposalRepository::getOneBySlugCacheKey(id: $slug));

        $indexer
            ->index(entityFQN: ClassUtils::getClass(object: $proposal->getWrappedObject()), identifier: 'proposal10')
            ->shouldBeCalled()
        ;
        $indexer->finishBulk()->shouldBeCalled();
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $this->changeContent($input, $user)->shouldBe(['proposal' => $proposal, 'shouldTriggerWorkflow' => false, 'participantAuthenticationRequired' => false]);
    }

    public function it_change_content_as_project_owner(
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
        AuthorizationCheckerInterface $authorizationChecker,
    ) {
        $input = new Argument();
        $this->setContainer($container);

        $values = [];
        $values['id'] = GlobalId::toGlobalId(type: 'Proposal', id: 'proposal10');
        $values['draft'] = false;
        $values['title'] = 'new title';
        $toggleManager->isActive(name: Manager::proposal_revisions)->willReturn(false);
        $authorizationChecker->isGranted(attribute: ProposalVoter::CHANGE_PROPOSAL_NOTATION, subject: $proposal)->willReturn(true);
        $proposalAuthor->getId()->willReturn('userSpyl');
        $proposalAuthor->getUsername()->willReturn('aUser');
        $proposalAuthor->isEmailConfirmed()->willReturn(true);
        $proposalAuthor->isAdmin()->willReturn(false);

        $proposalAccessResolver->__invoke(proposal: $proposal, args: \Prophecy\Argument::type(type: Argument::class), viewer: $owner)->willreturn([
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

        $proposalRepository->getProposalCountByStepAndContributor(step: $step, contributor: $owner)->willReturn(3);
        $proposalForm->getStep()->willReturn($step);
        $input->exchangeArray(array: $values);

        $proposal->getId()->willReturn('proposal10');
        $proposal->isDraft()->willReturn(false);
        $proposal->getAuthor()->willReturn($proposalAuthor);
        $proposal->getPublishedAt()->willReturn(new \DateTime());
        $proposal->isTrashed()->willReturn(false);
        $proposal->getTitle()->willReturn('Proposal modified by admin');
        $proposal->isInRevision()->willReturn(false);
        $proposal->canContribute(viewer: $owner)->willReturn(true);
        $proposal->setUpdateAuthor(updateAuthor: $owner)->shouldBeCalled();
        $proposal->getUpdateAuthor()->willReturn($owner);
        $proposal->getRevisions()->willReturn(new ArrayCollection());
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getLastModifiedAt()->willReturn(new \DateTime());
        $proposal->viewerIsAdminOrOwner(viewer: $owner)->willReturn(true);

        $proposalForm->isUsingFacebook()->willReturn(false);
        $proposalForm->isUsingInstagram()->willReturn(false);
        $proposalForm->isUsingWebPage()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(false);
        $proposalForm->isUsingYoutube()->willReturn(false);
        $proposalForm->isUsingLinkedIn()->willReturn(false);

        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);
        $proposalSocialNetworks->getProposal()->willReturn($proposal);
        $proposal
            ->setProposalSocialNetworks(proposalSocialNetworks: \Prophecy\Argument::type(type: ProposalSocialNetworks::class))
            ->shouldBeCalled()
        ;

        $proposal->getStep()->willReturn($step);
        $step->getPreventProposalEdit()->willReturn(false);

        $globalidResolver->resolve(uuidOrGlobalId: $values['id'], userOrAnon: $owner)->willReturn($proposal);

        $formFactory
            ->create(type: ProposalAdminType::class, data: $proposal, options: [
                'proposalForm' => $proposalForm,
                'validation_groups' => ['Default'],
            ])
            ->willReturn($form)
        ;
        $publisher
            ->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_UPDATE,
                message: \Prophecy\Argument::type(type: Message::class)
            )
            ->shouldNotBeCalled()
        ;
        $form
            ->submit(
                submittedData: [
                    'title' => 'new title',
                ],
                clearMissing: false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);
        $proposal->setUpdatedAt(updatedAt: \Prophecy\Argument::type(type: \DateTime::class))->shouldNotBeCalled();

        $form->remove(name: 'author')->shouldBeCalled();
        $form->remove(name: 'participant')->shouldBeCalled();

        $em->flush()->shouldBeCalled();

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);

        $slug = 'abc';
        $proposal->getSlug()->willReturn($slug);
        $cacheDriver->delete(id: ProposalRepository::getOneBySlugCacheKey(id: $slug));

        $indexer
            ->index(entityFQN: ClassUtils::getClass(object: $proposal->getWrappedObject()), identifier: 'proposal10')
            ->shouldBeCalled()
        ;
        $indexer->finishBulk()->shouldBeCalled();
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

        $this->changeContent($input, $owner)->shouldBe(['proposal' => $proposal, 'shouldTriggerWorkflow' => false, 'participantAuthenticationRequired' => false]);
    }

    public function it_change_content_as_role_admin(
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
        AuthorizationCheckerInterface $authorizationChecker,
    ) {
        $input = new Argument();
        $this->setContainer($container);

        $values = [];
        $values['id'] = GlobalId::toGlobalId(type: 'Proposal', id: 'proposal10');
        $values['draft'] = false;
        $values['title'] = 'new title';
        $values['estimation'] = 125.5;
        $container->get(id: Manager::class)->willReturn($toggleManager);
        $toggleManager->isActive(name: Manager::proposal_revisions)->willReturn(false);
        $authorizationChecker->isGranted(attribute: ProposalVoter::CHANGE_PROPOSAL_NOTATION, subject: $proposal)->willReturn(true);
        $proposalAuthor->getId()->willReturn('userSpyl');
        $proposalAuthor->getUsername()->willReturn('aUser');
        $proposalAuthor->isEmailConfirmed()->willReturn(true);
        $proposalAuthor->isAdmin()->willReturn(false);

        $proposalAccessResolver->__invoke(proposal: $proposal, args: \Prophecy\Argument::type(type: Argument::class), viewer: $admin)->willreturn([
            'canEdit' => true,
        ]);

        $admin->getId()->willReturn('userMaxime');
        $admin->getUsername()->willReturn('aUser');
        $admin->isEmailConfirmed()->willReturn(true);
        $admin->isAdmin()->willReturn(true);
        $admin->isConsentInternalCommunication()->willReturn(false);

        $proposalRepository->getProposalCountByStepAndContributor(step: $step, contributor: $admin)->willReturn(3);
        $proposalForm->getStep()->willReturn($step);
        $input->exchangeArray(array: $values);

        $proposal->getId()->willReturn('proposal10');
        $proposal->isDraft()->willReturn(false);
        $proposal->getAuthor()->willReturn($proposalAuthor);
        $proposal->getPublishedAt()->willReturn(new \DateTime());
        $proposal->isTrashed()->willReturn(false);
        $proposal->getTitle()->willReturn('Proposal modified by admin');
        $proposal->isInRevision()->willReturn(false);
        $proposal->canContribute(viewer: $admin)->willReturn(true);
        $proposal->setUpdateAuthor(updateAuthor: $admin)->shouldBeCalled();
        $proposal->getUpdateAuthor()->willReturn($admin);
        $proposal->getRevisions()->willReturn(new ArrayCollection());
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getLastModifiedAt()->willReturn(new \DateTime());
        $proposal->viewerIsAdminOrOwner(viewer: $admin)->willReturn(true);

        $proposalForm->isUsingFacebook()->willReturn(false);
        $proposalForm->isUsingInstagram()->willReturn(false);
        $proposalForm->isUsingWebPage()->willReturn(false);
        $proposalForm->isUsingTwitter()->willReturn(false);
        $proposalForm->isUsingYoutube()->willReturn(false);
        $proposalForm->isUsingLinkedIn()->willReturn(false);

        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);
        $proposalSocialNetworks->getProposal()->willReturn($proposal);
        $proposal
            ->setProposalSocialNetworks(proposalSocialNetworks: \Prophecy\Argument::type(type: ProposalSocialNetworks::class))
            ->shouldBeCalled()
        ;

        $proposal->getStep()->willReturn($step);
        $step->getPreventProposalEdit()->willReturn(false);

        $globalidResolver->resolve(uuidOrGlobalId: $values['id'], userOrAnon: $admin)->willReturn($proposal);

        $formFactory
            ->create(type: ProposalAdminType::class, data: $proposal, options: [
                'proposalForm' => $proposalForm,
                'validation_groups' => ['Default'],
            ])
            ->willReturn($form)
        ;
        $publisher
            ->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_UPDATE,
                message: \Prophecy\Argument::type(type: Message::class)
            )
            ->shouldNotBeCalled()
        ;
        $form
            ->submit(
                submittedData: [
                    'title' => 'new title',
                    'estimation' => 125.5,
                ],
                clearMissing: false
            )
            ->willReturn(null)
        ;
        $form->isValid()->willReturn(true);
        $proposal->setUpdatedAt(updatedAt: \Prophecy\Argument::type(type: \DateTime::class))->shouldNotBeCalled();

        $form->remove(name: 'author')->shouldBeCalled();
        $form->remove(name: 'participant')->shouldBeCalled();

        $em->flush()->shouldBeCalled();

        $em->getConfiguration()->willReturn($configuration);
        $configuration->getResultCacheImpl()->willReturn($cacheDriver);

        $slug = 'abc';
        $proposal->getSlug()->willReturn($slug);
        $cacheDriver->delete(id: ProposalRepository::getOneBySlugCacheKey(id: $slug));

        $indexer
            ->index(entityFQN: ClassUtils::getClass(object: $proposal->getWrappedObject()), identifier: 'proposal10')
            ->shouldBeCalled()
        ;
        $indexer->finishBulk()->shouldBeCalled();
        $input->exchangeArray(array: ['input' => $input->getArrayCopy()]);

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
        $proposal->setProposalSocialNetworks(proposalSocialNetworks: \Prophecy\Argument::any())->willReturn($proposal);
        $this::hydrateSocialNetworks($values, $proposal, $proposalForm, $create)->shouldReturn([
            'otherField' => 'value',
        ]);

        $proposalSocialNetworks->setWebPageUrl(webPageUrl: null)->shouldBeCalled();
        $proposalSocialNetworks->setFacebookUrl(facebookUrl: 'https://facebook.com/user')->shouldNotBeCalled();
        $proposalSocialNetworks->setTwitterUrl(twitterUrl: $values['twitterUrl'])->shouldBeCalled();
        $proposalSocialNetworks->setInstagramUrl(instagramUrl: $values['instagramUrl'])->shouldBeCalled();
        $proposalSocialNetworks->setLinkedInUrl(linkedInUrl: $values['linkedInUrl'])->shouldBeCalled();
        $proposalSocialNetworks->setYoutubeUrl(youtubeUrl: $values['youtubeUrl'])->shouldBeCalled();

        $proposal->getProposalSocialNetworks()->willReturn($proposalSocialNetworks);
        $this::hydrateSocialNetworks($values, $proposal, $proposalForm, $create)->shouldReturn([
            'otherField' => 'value',
        ]);
    }
}
