<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\GraphQL\Resolver\Post\PostUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalNewsCreateAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalNewsDeleteAdminMessage;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalNewsUpdateAdminMessage;
use Capco\AppBundle\Repository\PostRepository;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Component\Routing\RouterInterface;

class ProposalNewsNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        RouterInterface $router,
        private readonly PostRepository $postRepository,
        LocaleResolver $localeResolver,
        private readonly PostUrlResolver $urlResolver,
        private readonly UserRepository $userRepository
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
        $this->siteParams = $siteParams;
    }

    public function onCreate(Post $proposalNews): bool
    {
        $adminsSubscribedToProposalNews = $this->userRepository->findBy(criteria: [
            'subscribedToProposalNews' => true,
        ]);

        foreach ($adminsSubscribedToProposalNews as $admin) {
            $this->mailer->createAndSendMessage(
                type: ProposalNewsCreateAdminMessage::class,
                element: $proposalNews,
                params: [
                    'postURL' => $this->urlResolver->__invoke(post: $proposalNews),
                ],
                recipient: $admin
            );
        }

        return true;
    }

    public function onUpdate(Post $proposalNews): bool
    {
        $adminsSubscribedToProposalNews = $this->userRepository->findBy(criteria: [
            'subscribedToProposalNews' => true,
        ]);

        foreach ($adminsSubscribedToProposalNews as $admin) {
            $this->mailer->createAndSendMessage(
                type: ProposalNewsUpdateAdminMessage::class,
                element: $proposalNews,
                params: [
                    'postURL' => $this->urlResolver->__invoke(post: $proposalNews),
                ],
                recipient: $admin
            );
        }

        return true;
    }

    public function onDelete(array $proposalNews): bool
    {
        $adminsSubscribedToProposalNews = $this->userRepository->findBy(criteria: [
            'subscribedToProposalNews' => true,
        ]);
        foreach ($adminsSubscribedToProposalNews as $admin) {
            $this->mailer->createAndSendMessage(
                type: ProposalNewsDeleteAdminMessage::class,
                element: $element = null,
                params: [
                    'proposalName' => $proposalNews['proposalName'],
                    'projectName' => $proposalNews['projectName'],
                    'postAuthor' => $proposalNews['postAuthor'],
                ],
                recipient: $admin
            );
        }

        return true;
    }
}
