<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Enum\EmailingCampaignStatus;
use Capco\AppBundle\Mailer\EmailingCampaignSender;
use Capco\AppBundle\Repository\EmailingCampaignRepository;
use Capco\AppBundle\Slack\OmarDjinn;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class SendEmailingCampaignCommand extends Command
{
    public function __construct(
        private readonly EmailingCampaignSender $sender,
        private readonly EmailingCampaignRepository $repository,
        private readonly EntityManagerInterface $entityManager,
        private readonly OmarDjinn $omarDjinn,
        private readonly EmailingCampaignRepository $emailingCampaignRepository
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:send-emailing-campaign')
            ->addOption(
                name: 'time',
                shortcut: null,
                mode: InputOption::VALUE_OPTIONAL,
                description: '/!\ Should be used for CI only /!\ .The relative time you want to send email.',
                default: 'now'
            )
            ->addOption(name: 'campaignId', shortcut: null, mode: InputOption::VALUE_OPTIONAL, description: 'Send a single campaign by giving an id')
            ->setDescription(description: 'Send all emailing campaigns planned with past date or send a single one by giving an id')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $campaignId = $input->getOption(name: 'campaignId');
        if ($campaignId) {
            $this->sendSingleCampaign(emailingCampaignId: $campaignId, output: $output);

            return 0;
        }

        do {
            // Planned campaigns are retrieved from DB one by one to avoid concurrency when this command
            // is running multiple times in parallel (cronjob is planned every 5 min but timeout is 15 min
            // for campaigns with many users).
            $emailingCampaigns = $this->getEmailingCampaignsToBeSend(input: $input);

            if (\count(value: $emailingCampaigns) > 0) {
                $this->send(emailingCampaign: $emailingCampaigns[0], output: $output);
            }
        } while (\count(value: $emailingCampaigns) > 1);

        return 0;
    }

    private function sendSingleCampaign(string $emailingCampaignId, OutputInterface $output): void
    {
        $emailingCampaign = $this->emailingCampaignRepository->find(id: $emailingCampaignId);

        if (!$emailingCampaign) {
            throw new \Exception(message: "EmailingCampaign with id : {$emailingCampaignId} not found");
        }

        $this->send(emailingCampaign: $emailingCampaign, output: $output);
    }

    /**
     * @return array<int, EmailingCampaign>
     */
    private function getEmailingCampaignsToBeSend(InputInterface $input): array
    {
        $dateTime = new \DateTime(datetime: $input->getOption(name: 'time'));

        return $this->repository->findPlannedOrSending(sendAt: $dateTime);
    }

    private function send(EmailingCampaign $emailingCampaign, OutputInterface $output): void
    {
        $emailingCampaign->setStatus(status: EmailingCampaignStatus::SENDING);
        $this->persistAndFlush(emailingCampaign: $emailingCampaign);
        $this->logBefore(output: $output, emailingCampaign: $emailingCampaign);

        try {
            $count = $this->sender->send(emailingCampaign: $emailingCampaign);
            $this->persistAndFlush(emailingCampaign: $emailingCampaign);
            $this->logAfter(output: $output, count: $count);
        } catch (\Exception $exception) {
            $this->logFail(output: $output, exception: $exception);
        }
    }

    private function logBefore(OutputInterface $output, EmailingCampaign $emailingCampaign): void
    {
        $output->writeln(
            messages: '<info>Sending EmailingCampaign ' . $emailingCampaign->getName() . '</info>'
        );
        $this->omarDjinn->sendBefore(emailingCampaign: $emailingCampaign);
    }

    private function logAfter(OutputInterface $output, int $count): void
    {
        $output->writeln(messages: "<info>Sent to {$count} recipients</info>");
        $this->omarDjinn->sendAfter(count: $count);
    }

    private function logFail(OutputInterface $output, \Exception $exception): void
    {
        $errorMessage = $exception->getMessage();
        $output->writeln(messages: '<error>' . $errorMessage . '</error>');
        $this->omarDjinn->sendFail(errorMessage: $errorMessage);
    }

    private function persistAndFlush(EmailingCampaign $emailingCampaign): void
    {
        $this->entityManager->persist($emailingCampaign);
        $this->entityManager->flush();
    }
}
