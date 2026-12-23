<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostTranslation;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Form\ProposalPostType;
use Capco\AppBundle\GraphQL\Mutation\AddProposalNewsMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Post\PostUrlResolver;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormFactoryInterface;

class AddProposalNewsMutationSpec extends ObjectBehavior
{
    public function let(
        EntityManagerInterface $em,
        FormFactoryInterface $formFactory,
        GlobalIdResolver $globalIdResolver,
        LoggerInterface $logger,
        LocaleRepository $localeRepository,
        Publisher $publisher,
        PostUrlResolver $urlResolver
    ) {
        $this->beConstructedWith(
            $em,
            $formFactory,
            $globalIdResolver,
            $logger,
            $localeRepository,
            $publisher,
            $urlResolver
        );
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(AddProposalNewsMutation::class);
    }

    public function it_returns_userError_if_not_found(
        GlobalIdResolver $globalIdResolver,
        User $viewer
    ) {
        $arguments = new Arg();

        $arguments->offsetSet(offset: 'proposalId', value: '123456');
        $globalIdResolver->resolve(uuidOrGlobalId: '123456', userOrAnon: $viewer)->willReturn(null);
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);
        $payload = $this->__invoke($arguments, $viewer);
        $payload['errorCode']->shouldBe('PROPOSAL_NOT_FOUND');
    }

    public function it_returns_userError_if_access_denied(
        GlobalIdResolver $globalIdResolver,
        User $viewer,
        User $proposalAuthor,
        Proposal $proposal
    ) {
        $arguments = new Arg();

        $proposalAuthor->getId()->willReturn('proposalAuthor');
        $proposal->getAuthor()->willReturn($proposalAuthor);
        $viewer->getId()->willReturn('viewer');
        $viewer->isAdmin()->willReturn(false);
        $arguments->offsetSet(offset: 'proposalId', value: '123456');
        $globalIdResolver->resolve(uuidOrGlobalId: '123456', userOrAnon: $viewer)->willReturn($proposal);
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);
        $payload = $this->__invoke($arguments, $viewer);
        $payload['errorCode']->shouldBe('ACCESS_DENIED');
    }

    public function it_returns_userError_if_step_dont_allow_news(
        GlobalIdResolver $globalIdResolver,
        User $viewer,
        Project $project,
        CollectStep $currentStep,
        Proposal $proposal
    ) {
        $arguments = new Arg();
        $proposal->getAuthor()->willReturn($viewer);
        $proposal->isProposalAuthorAllowedToAddNews()->willReturn(false);
        $proposal->getProject()->willReturn($project);
        $viewer->getId()->willReturn('viewer');
        $viewer->isAdmin()->willReturn(false);
        $arguments->offsetSet(offset: 'proposalId', value: '123456');
        $globalIdResolver->resolve(uuidOrGlobalId: '123456', userOrAnon: $viewer)->willReturn($proposal);

        $project->getCurrentStep()->willReturn(null);
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);
        $payload = $this->__invoke($arguments, $viewer);
        $payload['errorCode']->shouldBe('PROPOSAL_DOESNT_ALLOW_NEWS');

        $project->getCurrentStep()->willReturn($currentStep);
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);
        $payload = $this->__invoke($arguments, $viewer);
        $payload['errorCode']->shouldBe('PROPOSAL_DOESNT_ALLOW_NEWS');
    }

    public function it_persists_new_proposal_news_and_send_notification(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        User $viewer,
        Project $project,
        CollectStep $currentStep,
        Proposal $proposal,
        Post $proposalPost,
        PostTranslation $proposalPostTranslation,
        LocaleRepository $localeRepository,
        ProposalForm $proposalForm,
        Form $form,
        ProposalFormNotificationConfiguration $config,
        Publisher $publisher,
        PostUrlResolver $urlResolver
    ) {
        $arguments = new Arg();

        $this->mockData(
            em: $em,
            globalIdResolver: $globalIdResolver,
            formFactory: $formFactory,
            arguments: $arguments,
            viewer: $viewer,
            project: $project,
            currentStep: $currentStep,
            proposal: $proposal,
            proposalPost: $proposalPost,
            proposalPostTranslation: $proposalPostTranslation,
            localeRepository: $localeRepository,
            proposalForm: $proposalForm,
            form: $form,
            config: $config,
            urlResolver: $urlResolver
        );
        $proposalPost->getId()->WillReturn('123456');
        $config->isOnProposalNewsCreate()->willReturn(true);
        $publisher
            ->publish(messageType: Argument::any(), message: Argument::type(type: Message::class))
            ->shouldBeCalled()
        ;
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);

        $payload = $this->__invoke($arguments, $viewer);

        $payload['errorCode']->shouldBe(null);
        $payload['proposalPost']->shouldHaveType(Post::class);
        $payload['proposal']->shouldHaveType(Proposal::class);
        $payload['postURL']->shouldBe('http://capco.dev/project/step/proposal/blog/ticket');
    }

    public function it_persists_new_proposal_news_and_dont_send_notification(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        User $viewer,
        Project $project,
        CollectStep $currentStep,
        Proposal $proposal,
        Post $proposalPost,
        PostTranslation $proposalPostTranslation,
        LocaleRepository $localeRepository,
        ProposalForm $proposalForm,
        Form $form,
        ProposalFormNotificationConfiguration $config,
        Publisher $publisher,
        PostUrlResolver $urlResolver
    ) {
        $arguments = new Arg();

        $this->mockData(
            em: $em,
            globalIdResolver: $globalIdResolver,
            formFactory: $formFactory,
            arguments: $arguments,
            viewer: $viewer,
            project: $project,
            currentStep: $currentStep,
            proposal: $proposal,
            proposalPost: $proposalPost,
            proposalPostTranslation: $proposalPostTranslation,
            localeRepository: $localeRepository,
            proposalForm: $proposalForm,
            form: $form,
            config: $config,
            urlResolver: $urlResolver
        );

        $config->isOnProposalNewsCreate()->willReturn(false);
        $proposalPost->getId()->WillReturn('123456');

        $publisher
            ->publish(messageType: Argument::any(), message: Argument::type(type: Message::class))
            ->shouldNotBeCalled()
        ;
        $arguments->exchangeArray(array: ['input' => $arguments->getArrayCopy()]);

        $payload = $this->__invoke($arguments, $viewer);

        $payload['errorCode']->shouldBe(null);
        $payload['proposalPost']->shouldHaveType(Post::class);
        $payload['proposal']->shouldHaveType(Proposal::class);
        $payload['postURL']->shouldBe('http://capco.dev/project/step/proposal/blog/ticket');
    }

    private function mockData(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        Arg $arguments,
        User $viewer,
        Project $project,
        CollectStep $currentStep,
        Proposal $proposal,
        Post $proposalPost,
        PostTranslation $proposalPostTranslation,
        LocaleRepository $localeRepository,
        ProposalForm $proposalForm,
        Form $form,
        ProposalFormNotificationConfiguration $config,
        PostUrlResolver $urlResolver
    ) {
        $viewer->getId()->willReturn('viewer');
        $viewer->isAdmin()->willReturn(false);
        $viewer->hasRole(role: 'ROLE_USER')->willReturn(true);

        $proposalForm->getNotificationsConfiguration()->willReturn($config);
        $proposal->getProposalForm()->willReturn($proposalForm);
        $proposal->getAuthor()->willReturn($viewer);
        $proposal->isProposalAuthorAllowedToAddNews()->willReturn(true);
        $project->getCurrentStep()->willReturn($currentStep);
        $proposal->getProject()->willReturn($project);

        $arguments->offsetSet(offset: 'proposalId', value: '123456');
        $globalIdResolver->resolve(uuidOrGlobalId: '123456', userOrAnon: $viewer)->willReturn($proposal);
        $proposalPost->getAuthorsObject()->willReturn(new ArrayCollection(elements: [$viewer->getWrappedObject()]));
        $proposalPost->getUpdatedAt()->willReturn(Argument::type(type: \DateTime::class));
        $proposalPost->isDisplayedOnBlog()->willReturn(false);
        $proposalPost->getThemes()->willReturn(new ArrayCollection(elements: []));
        $proposalPost
            ->translate()
            ->getObjectProphecy()
            ->getSlug()
            ->willReturn('blog-ticket')
        ;
        $proposalPost
            ->getTranslations()
            ->willReturn(new ArrayCollection(elements: [$proposalPostTranslation->getWrappedObject()]))
        ;
        $proposalPost
            ->getProposals()
            ->willReturn(new ArrayCollection(elements: [$proposal->getWrappedObject()]))
        ;

        $translation = [
            'fr-FR' => [
                'locale' => 'fr-FR',
                'title' > 'Mon titre',
                'body' => '<script>alert("My body");</script>',
                'abstract' => 'My abstract',
            ],
        ];
        $values = [
            'proposalId' => '123456',
            'translations' => $translation,
        ];

        $formData = [
            'translations' => $translation,
        ];

        $urlResolver
            ->__invoke(post: Argument::type(type: Post::class))
            ->willReturn('http://capco.dev/project/step/proposal/blog/ticket')
        ;
        $form->submit(submittedData: $formData, clearMissing: false)->willReturn(null);
        $form->isValid()->willReturn(true);
        $formFactory
            ->create(type: ProposalPostType::class, data: Argument::type(type: Post::class))
            ->willReturn($form)
        ;
        $arguments->exchangeArray(array: array_replace($arguments->getArrayCopy(), $values));
        $localeRepository->findEnabledLocalesCodes()->willReturn(['fr-FR']);

        $em->persist(Argument::type(type: Post::class))->shouldBeCalled();
        $em->flush()->shouldBeCalled();
    }
}
