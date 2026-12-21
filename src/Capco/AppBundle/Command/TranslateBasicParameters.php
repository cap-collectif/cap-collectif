<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class TranslateBasicParameters extends Command
{
    private const PARAMETERS = [
        'global.site.fullname',
        'global.site.organization_name',
        'admin.mail.notifications.receive_address',
    ];
    private readonly LocaleRepository $localeRepository;
    private readonly SiteParameterRepository $siteParameterRepository;

    public function __construct(
        string $name,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct(name: $name);
        $this->localeRepository = $this->entityManager->getRepository(Locale::class);
        $this->siteParameterRepository = $this->entityManager->getRepository(SiteParameter::class);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:reset:translate-parameters')
            ->setDescription(description: 'translate basic parameters')
            ->addOption(
                name: 'defaultLocale',
                shortcut: 'c',
                mode: InputOption::VALUE_REQUIRED,
                description: 'code of the default locale'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $output->writeln(messages: '<info>Translate basic parameters : </info>');
        $defaultLocale = $input->getOption(name: 'defaultLocale');
        $locales = $this->getLocales(defaultLocaleCode: $defaultLocale, output: $output);

        foreach (self::PARAMETERS as $parameterKey) {
            $defaultValue = $this->getDefaultValue(parameterKey: $parameterKey, defaultLocaleCode: $defaultLocale);
            $this->getAndTranslateSiteParameter(parameterKey: $parameterKey, defaultValue: $defaultValue, locales: $locales, output: $output);
        }

        $this->entityManager->flush();

        return 0;
    }

    private function getAndTranslateSiteParameter(
        string $parameterKey,
        string $defaultValue,
        array $locales,
        OutputInterface $output
    ): ?SiteParameter {
        $siteParameter = $this->getSiteParameter(keyname: $parameterKey);
        if (null === $siteParameter) {
            $output->writeln(messages: "<error>Parameter {$parameterKey} not found</error>");
        } else {
            self::translateSiteParameter(siteParameter: $siteParameter, defaultValue: $defaultValue, locales: $locales);
            $this->entityManager->persist($siteParameter);
        }

        return $siteParameter;
    }

    private static function translateSiteParameter(
        SiteParameter $siteParameter,
        string $defaultValue,
        array $locales
    ): void {
        $siteParameter->getNewTranslations()->clear();
        foreach ($locales as $localeCode) {
            $siteParameter->setValue(value: $defaultValue, locale: $localeCode);
        }
        $siteParameter->mergeNewTranslations();
    }

    private function getSiteParameter(string $keyname): ?SiteParameter
    {
        return $this->siteParameterRepository->findOneBy(criteria: [
            'keyname' => $keyname,
        ]);
    }

    private function getDefaultValue(string $parameterKey, string $defaultLocaleCode): string
    {
        return $this->siteParameterRepository->getValue(keyname: $parameterKey, locale: $defaultLocaleCode);
    }

    /**
     * @return list<object>
     */
    private function getLocales(string $defaultLocaleCode, OutputInterface $output): array
    {
        $locales = [];
        foreach ($this->localeRepository->findAll() as $locale) {
            if ($locale->getCode() !== $defaultLocaleCode) {
                $locales[] = $locale;
                $output->writeln(
                    messages: '... ' . $locale->getTraductionKey() . ' (' . $locale->getCode() . ')'
                );
            }
        }

        return $locales;
    }
}
