<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Helper\ConvertCsvToArray;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class UnsubscribeUserFromCsvCommand extends Command
{
    protected static $defaultName = 'capco:user:unsubscribe';

    public function __construct(
        ?string $name,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly ConvertCsvToArray $convertCsvToArray,
        private readonly SendInBluePublisher $sendInBluePublisher
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setDescription(description: 'Unsubscribe user list from CSV')->addArgument(
            name: 'filePath',
            mode: InputArgument::REQUIRED,
            description: 'Please provide the path of the file you want to use.'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $this->import(input: $input, output: $output);

        return 0;
    }

    protected function import(InputInterface $input, OutputInterface $output)
    {
        $filePath = $input->getArgument(name: 'filePath');
        $data = $this->convertCsvToArray->convert(filename: $filePath);

        foreach ($data as $key => $row) {
            $user = $this->userRepository->findOneBy(criteria: ['email' => $row['EMAIL']]);
            if ($user instanceof User) {
                $user->setConsentExternalCommunication(consentExternalCommunication: false);
                if ($user->isConsentInternalCommunication()) {
                    $this->sendInBluePublisher->pushToSendinblue(method: 'blackListUser', args: ['email' => $user->getEmail()]);
                    $user->setConsentInternalCommunication(consentInternalCommunication: false);
                }
            } else {
                $output->writeln(messages: '<info>User not found with email: ' . $row['EMAIL'] . '</info>');
            }
        }

        $this->em->flush();
    }
}
