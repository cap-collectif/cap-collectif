<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\Entity\SmsCredit;
use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\GraphQL\Resolver\Argument\ArgumentUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Sms\AlertSmsConsumedCreditMessage;
use Capco\AppBundle\Mailer\Message\Sms\CreateSmsOrderMessage;
use Capco\AppBundle\Mailer\Message\Sms\InitialSmsCreditMessage;
use Capco\AppBundle\Mailer\Message\Sms\RefillSmsCreditMessage;
use Capco\AppBundle\Mailer\Message\Sms\RefillSmsOrderMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class SmsNotifier extends BaseNotifier
{
    private const BUSINESS_TEAM_EMAIL = 'developpement@cap-collectif.com';
    protected TranslatorInterface $translator;

    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        protected ArgumentUrlResolver $argumentUrlResolver,
        RouterInterface $router,
        LocaleResolver $localeResolver,
        private readonly RequestContext $context,
        private readonly UserRepository $userRepository
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onCreateSmsOrder(SmsOrder $smsOrder): void
    {
        $platformLink = "{$this->context->getScheme()}://{$this->context->getHost()}";

        $this->mailer->createAndSendMessage(
            type: CreateSmsOrderMessage::class,
            element: $smsOrder,
            params: [
                'platformLink' => $platformLink,
                'platformName' => $this->siteParams->getValue(key: 'global.site.fullname'),
            ],
            recipient: null,
            recipientEmail: self::BUSINESS_TEAM_EMAIL
        );
    }

    public function onInitialSmsCredit(SmsCredit $smsCredit): void
    {
        $users = $this->userRepository->findByRoleAdminOrSuperAdmin();

        $platformLink = "{$this->context->getScheme()}://{$this->context->getHost()}";
        $projectsUrl = "{$platformLink}/admin-next/projects";

        foreach ($users as $user) {
            $this->mailer->createAndSendMessage(
                type: InitialSmsCreditMessage::class,
                element: $smsCredit,
                params: [
                    'platformLink' => $platformLink,
                    'platformName' => $this->siteParams->getValue(key: 'global.site.fullname'),
                    'projectsUrl' => $projectsUrl,
                ],
                recipient: null,
                recipientEmail: $user->getEmail()
            );
        }
    }

    public function onRefillSmsOrder(SmsOrder $smsOrder): void
    {
        $platformLink = "{$this->context->getScheme()}://{$this->context->getHost()}";

        $this->mailer->createAndSendMessage(
            type: RefillSmsOrderMessage::class,
            element: $smsOrder,
            params: [
                'platformLink' => $platformLink,
                'platformName' => $this->siteParams->getValue(key: 'global.site.fullname'),
            ],
            recipient: null,
            recipientEmail: self::BUSINESS_TEAM_EMAIL
        );
    }

    public function onRefillSmsCredit(SmsCredit $smsCredit): void
    {
        $users = $this->userRepository->findByRoleAdminOrSuperAdmin();

        $platformLink = "{$this->context->getScheme()}://{$this->context->getHost()}";
        $adminUrl = "{$platformLink}/admin-next/secure-participation";

        foreach ($users as $user) {
            $this->mailer->createAndSendMessage(
                type: RefillSmsCreditMessage::class,
                element: $smsCredit,
                params: [
                    'platformLink' => $platformLink,
                    'platformName' => $this->siteParams->getValue(key: 'global.site.fullname'),
                    'adminUrl' => $adminUrl,
                ],
                recipient: null,
                recipientEmail: $user->getEmail()
            );
        }
    }

    public function onAlertSmsConsumedCredit(int $remainingCredits, int $remainingCreditsPercent): void
    {
        $users = $this->userRepository->findByRoleAdminOrSuperAdmin();

        $platformLink = "{$this->context->getScheme()}://{$this->context->getHost()}";
        $adminUrl = "{$platformLink}/admin-next/secure-participation";

        $emails = [];

        foreach ($users as $key => $user) {
            $emails[$key] = $user->getEmail();
        }
        $emails[] = self::BUSINESS_TEAM_EMAIL;
        foreach ($emails as $email) {
            $this->mailer->createAndSendMessage(
                type: AlertSmsConsumedCreditMessage::class,
                element: null,
                params: [
                    'platformName' => $this->siteParams->getValue(key: 'global.site.fullname'),
                    'remainingCredits' => $remainingCredits,
                    'remainingCreditsPercent' => $remainingCreditsPercent,
                    'adminUrl' => $adminUrl,
                ],
                recipient: null,
                recipientEmail: $email
            );
        }
    }
}
