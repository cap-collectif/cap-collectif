<?php

namespace Capco\AppBundle\Processor\Sms;

use Capco\AppBundle\Notifier\SmsNotifier;
use Capco\AppBundle\Repository\SmsCreditRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class SmsCreditInitialCreditProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly SmsCreditRepository $smsCreditRepository,
        private readonly SmsNotifier $notifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $id = $json['smsCreditId'];
        $smsCredit = $this->smsCreditRepository->find(id: $id);
        if (!$smsCredit) {
            throw new \RuntimeException(message: 'Unable to find sms_credit with id : ' . $id);
        }

        $this->notifier->onInitialSmsCredit(smsCredit: $smsCredit);

        return true;
    }
}
