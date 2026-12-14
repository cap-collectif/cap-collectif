<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\SmsRemainingCreditEmailAlert;
use Capco\AppBundle\Enum\RemainingSmsCreditStatus;
use Capco\AppBundle\Repository\SmsCreditRepository;
use Capco\AppBundle\Repository\SmsRemainingCreditEmailAlertRepository;
use Capco\AppBundle\Service\SmsAnalyticsHelper;
use Doctrine\ORM\EntityManagerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class SendSmsCreditConsumptionAlertCommand extends Command
{
    public function __construct(
        string $name,
        private readonly EntityManagerInterface $em,
        private readonly SmsCreditRepository $smsCreditRepository,
        private readonly SmsRemainingCreditEmailAlertRepository $smsRemainingCreditEmailAlertRepository,
        private readonly SmsAnalyticsHelper $smsAnalyticsHelper,
        private readonly Publisher $publisher
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:sms-credit-consumption-alert')
            ->setDescription(description: 'send email alert if sms credit is running low')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $remainingCreditsAmount = $this->smsAnalyticsHelper->getRemainingCreditsAmount();

        if (!$remainingCreditsAmount) {
            $output->writeln(messages: 'no remaining credits found');

            return 1;
        }

        $status = $this->smsAnalyticsHelper->getRemainingCreditsStatus();
        $error = $this->sendEmailNotification(status: $status, remainingCreditsAmount: $remainingCreditsAmount);

        if ($error) {
            $output->writeln(messages: $error);

            return 1;
        }

        return 0;
    }

    private function sendEmailNotification(string $status, int $remainingCreditsAmount): ?string
    {
        $mostRecentRefill = $this->smsCreditRepository->findMostRecent();
        // we check if we already sent an alert for the most recent credit re-fill and this status
        $emailAlreadySent = $this->smsRemainingCreditEmailAlertRepository->findOneBy(criteria: ['status' => $status, 'smsCredit' => $mostRecentRefill]);

        $percent = null;
        if ($emailAlreadySent) {
            return 'email already sent for this credit re-fill and status';
        }
        if (RemainingSmsCreditStatus::IDLE === $status) {
            return 'status IDLE';
        }
        if (RemainingSmsCreditStatus::LOW === $status) {
            $percent = 75;
        }
        if (RemainingSmsCreditStatus::VERY_LOW === $status) {
            $percent = 90;
        }
        if (RemainingSmsCreditStatus::TOTAL === $status) {
            $percent = 100;
        }

        $this->publisher->publish(
            messageType: 'sms_credit.alert_consumed_credit',
            message: new Message(
                body: json_encode(value: [
                    'remainingCreditsAmount' => $remainingCreditsAmount,
                    'percent' => $percent,
                ])
            )
        );

        $emailAlert = new SmsRemainingCreditEmailAlert();
        $emailAlert->setStatus(status: $status);
        $emailAlert->setSmsCredit(smsCredit: $mostRecentRefill);

        $this->em->persist($emailAlert);
        $this->em->flush();

        return null;
    }
}
