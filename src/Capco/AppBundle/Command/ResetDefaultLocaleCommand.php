<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\Locale;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ResetDefaultLocaleCommand extends Command
{
    public function __construct(
        string $name,
        private readonly EntityManagerInterface $em
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:reset:default-locale')
            ->setDescription(description: 'Set default locale while reinit')
            ->addOption(name: 'code', shortcut: 'c', mode: InputOption::VALUE_REQUIRED, description: 'Locale code use by default.')
            ->addOption(name: 'locale', shortcut: 'l', mode: InputOption::VALUE_REQUIRED, description: 'Language translation key.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if ($this->isDefaultLocaleMissing()) {
            $localeCode = $input->getOption(name: 'code');
            $localeTranslationKey = $input->getOption(name: 'locale');
            $this->setDefaultLocale(localeCode: $localeCode, localeTransKey: $localeTranslationKey);
        }

        return 0;
    }

    private function setDefaultLocale(string $localeCode, string $localeTransKey): Locale
    {
        $defaultLocale = new Locale(code: $localeCode, traductionKey: $localeTransKey);
        $defaultLocale->enable();
        $defaultLocale->publish();
        $defaultLocale->setDefault();
        $this->em->persist($defaultLocale);
        $this->em->flush();

        return $defaultLocale;
    }

    private function isDefaultLocaleMissing(): bool
    {
        return empty(
            $this->em->getRepository(Locale::class)->findBy(criteria: [
                'default' => true,
            ])
        );
    }
}
