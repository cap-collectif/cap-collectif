<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\GraphQL\Resolver\Argument\ArgumentUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Argument\NewArgumentModeratorMessage;
use Capco\AppBundle\Mailer\Message\Argument\TrashedArgumentAuthorMessage;
use Capco\AppBundle\Mailer\Message\Argument\UpdateArgumentModeratorMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ArgumentNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        protected ArgumentUrlResolver $argumentUrlResolver,
        RouterInterface $router,
        protected TranslatorInterface $translator,
        protected UserUrlResolver $userUrlResolver,
        LocaleResolver $localeResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onCreation(Argument $argument)
    {
        $consultation = $argument->getStep()->getFirstConsultation();

        if ($consultation && $consultation->isModeratingOnCreate()) {
            $params = [
                'moderableURL' => $this->argumentUrlResolver->__invoke(argument: $argument),
                'authorURL' => $this->userUrlResolver->__invoke(user: $argument->getAuthor()),
            ];
            $this->mailer->createAndSendMessage(
                type: NewArgumentModeratorMessage::class,
                element: $argument,
                params: $params
            );
        }
    }

    public function onUpdate(Argument $argument)
    {
        $consultation = $argument->getStep()->getFirstConsultation();

        if ($consultation && $consultation->isModeratingOnUpdate()) {
            $this->mailer->createAndSendMessage(type: UpdateArgumentModeratorMessage::class, element: $argument, params: [
                'moderableURL' => $this->argumentUrlResolver->__invoke(argument: $argument),
                'authorURL' => $this->userUrlResolver->__invoke(user: $argument->getAuthor()),
            ]);
        }
    }

    public function onTrash(Argument $argument)
    {
        $this->mailer->createAndSendMessage(
            type: TrashedArgumentAuthorMessage::class,
            element: $argument,
            params: ['elementURL' => $this->argumentUrlResolver->__invoke(argument: $argument)],
            recipient: $argument->getAuthor()
        );
    }
}
