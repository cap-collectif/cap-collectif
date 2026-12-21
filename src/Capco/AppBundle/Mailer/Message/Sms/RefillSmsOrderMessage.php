<?php

namespace Capco\AppBundle\Mailer\Message\Sms;

use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class RefillSmsOrderMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'create.sms.order.email.subject';
    public const TEMPLATE = '@CapcoMail/Sms/refillSmsOrder.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(SmsOrder $smsOrder, array $params): array
    {
        return [
            'amount' => $smsOrder->getAmount(),
            'baseUrl' => $params['baseURL'],
            'platformName' => $params['platformName'],
            'platformLink' => $params['platformLink'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(SmsOrder $smsOrder, array $params): array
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
            'amount' => 2000,
            'baseUrl' => '/capco',
            'platformName' => 'capco',
            'platformLink' => 'https://cap-collectif.com',
            'user_locale' => 'fr',
            'projectsUrl' => '/projects',
        ];
    }
}
