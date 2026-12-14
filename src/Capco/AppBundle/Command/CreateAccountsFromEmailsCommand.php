<?php

namespace Capco\AppBundle\Command;

use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;

class CreateAccountsFromEmailsCommand extends Command
{
    public function __construct(
        ?string $name,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordEncoderInterface $passwordEncoder
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:import:user-acounts-from-emails')
            ->setDescription(description: 'Create users from a list of emails')
            ->addOption(
                name: 'force',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to force the creation'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$input->getOption(name: 'force')) {
            $output->writeln(
                messages: 'This command will add some data in your project, if you\'re sure that you want those data, go ahead and add --force'
            );
            $output->writeln(messages: 'Please set the --force option to run this command');

            return 1;
        }

        $finder = new Finder();
        $finder
            ->files()
            ->in(dirs: '.')
            ->name(patterns: 'mails.txt')
        ;

        $contents = '';
        foreach ($finder as $file) {
            $output->writeln(messages: 'File found !');
            $contents = $file->getContents();
        }

        $emails = explode(separator: ' ', string: $contents);
        $dump = '';
        foreach ($emails as $key => $email) {
            $email = filter_var(value: $email, filter: \FILTER_SANITIZE_EMAIL);
            $output->writeln(messages: 'Creating account for ' . $email);

            $username = 'DRIVE' . ($key + 1);
            $password = bin2hex(string: openssl_random_pseudo_bytes(length: 4));

            $user = new User();
            $user->setUsername(username: $username);
            $user->setEmail(email: $email);
            $user->setPassword(password: $this->passwordEncoder->encodePassword(user: $user, plainPassword: $password));
            $user->setEnabled(enabled: true);
            $this->entityManager->persist($user);
            $this->entityManager->flush();
            $dump .= $email . ' ' . $username . ' ' . $password . "\r\n";
        }

        (new Filesystem())->dumpFile(filename: 'dump.txt', content: $dump);

        $output->writeln(messages: \count(value: $emails) . ' accounts have been created !');

        return 0;
    }
}
