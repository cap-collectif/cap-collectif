<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\DBAL\Enum\MailerType;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Entity\UserInviteEmailMessage;
use Capco\AppBundle\Repository\UserInviteRepository;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\Bridge\Mailchimp\Transport\MandrillApiTransport;
use Symfony\Component\Mailer\Bridge\Mailjet\Transport\MailjetApiTransport;

class CheckUserInviteStatusCommand extends Command
{
    protected static $defaultName = 'capco:check:user-invite-status';

    public function __construct(
        private readonly Publisher $publisher,
        private readonly UserInviteRepository $inviteRepository,
        ?string $name
    ) {
        parent::__construct(name: $name);
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:check:user-invite-status')
            ->setDescription(description: 'Check status of already sent UserInvite.')
            ->addOption(name: 'status', shortcut: 's', mode: InputOption::VALUE_OPTIONAL, description: 'Filter invitations by status')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (
            ($optionStatus = $input->getOption(name: 'status'))
            && !\in_array(
                needle: $optionStatus,
                haystack: [
                    UserInviteEmailMessage::WAITING_SENDING,
                    UserInviteEmailMessage::SENT,
                    UserInviteEmailMessage::SEND_FAILURE,
                ],
                strict: true
            )
        ) {
            throw new InvalidOptionException(message: 'The given status does not match anny existing UserInvite status.');
        }

        /** @var UserInvite[] $invitations */
        $invitations = $this->inviteRepository->getNotExpiredInvitationsByStatus(status: $optionStatus);
        $output->writeln(messages: '<info>' . \count(value: $invitations) . ' invitations to re-publish.</info>');
        foreach ($invitations as $invitation) {
            $output->writeln(
                messages: '<info>Re-publishing invitation with id : ' . $invitation->getId() . '</info>'
            );

            /** @var UserInviteEmailMessage $lastEmailMessage */
            $lastEmailMessage = $invitation->getEmailMessages()->last();
            $usedProviderClass = MailerType::MAILJET === $lastEmailMessage->getMailerType()
                ? MailjetApiTransport::class
                : MandrillApiTransport::class;
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::USER_INVITE_CHECK,
                message: new Message(
                    body: json_encode(value: [
                        'id' => $lastEmailMessage->getId(),
                        'provider' => $usedProviderClass,
                    ], flags: \JSON_THROW_ON_ERROR)
                )
            );
        }
        $output->writeln(messages: '<info>Done re-publishing, bye !</info>');

        return true;
    }
}
