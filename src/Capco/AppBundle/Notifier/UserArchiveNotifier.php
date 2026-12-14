<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\UserArchive;
use Capco\AppBundle\GraphQL\Resolver\User\UserLoginAndShowDataUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\UserArchive\UserArchiveGeneratedMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\Routing\RouterInterface;

final class UserArchiveNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        private readonly UserLoginAndShowDataUrlResolver $userLoginAndShowDataUrlResolver,
        RouterInterface $router,
        LocaleResolver $localeResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
        $this->router = $router;
    }

    public function onUserArchiveGenerated(UserArchive $archive): void
    {
        $this->mailer->createAndSendMessage(
            type: UserArchiveGeneratedMessage::class,
            element: $archive,
            params: [
                'downloadURL' => $this->userLoginAndShowDataUrlResolver->__invoke(
                    user: $archive->getUser()
                ),
            ],
            recipient: $archive->getUser()
        );
    }
}
