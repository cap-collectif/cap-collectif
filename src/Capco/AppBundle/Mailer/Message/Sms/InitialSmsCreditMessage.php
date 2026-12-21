<?php

namespace Capco\AppBundle\Mailer\Message\Sms;

use Capco\AppBundle\Entity\SmsCredit;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class InitialSmsCreditMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'initial.sms.credit.email.subject';
    public const TEMPLATE = '@CapcoMail/Sms/initialSmsCredit.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(SmsCredit $smsCredit, array $params): array
    {
        return [
            'amount' => $smsCredit->getAmount(),
            'baseUrl' => $params['baseURL'],
            'platformName' => $params['platformName'],
            'platformLink' => $params['platformLink'],
            'projectsUrl' => $params['projectsUrl'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(SmsCredit $smsCredit, array $params): array
    {
        return [
            'platformName' => $params['platformName'],
        ];
    }

    /**
     * @return array{amount: int, baseUrl: string, platformName: string, platformLink: string, user_locale: string, projectsUrl: string}
     */
    public static function mockData(): array
    {
        return [
            'amount' => 1000,
            'baseUrl' => '/capco',
            'platformName' => 'capco',
            'platformLink' => 'https://cap-collectif.com',
            'user_locale' => 'fr',
            'projectsUrl' => '/projects',
        ];
    }
}
