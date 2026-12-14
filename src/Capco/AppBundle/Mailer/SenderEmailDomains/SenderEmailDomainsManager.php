<?php

namespace Capco\AppBundle\Mailer\SenderEmailDomains;

use Capco\AppBundle\Entity\ExternalServiceConfiguration;
use Capco\AppBundle\Entity\SenderEmailDomain;
use Capco\AppBundle\Repository\SenderEmailDomainRepository;
use Doctrine\ORM\EntityManagerInterface;

class SenderEmailDomainsManager
{
    public function __construct(
        private readonly string $environment,
        private readonly SenderEmailDomainRepository $repository,
        private readonly EntityManagerInterface $em,
        private readonly MailjetClient $mailjetClient,
        private readonly MandrillClient $mandrillClient
    ) {}

    public function getSenderEmailDomains(): array
    {
        $domains = $this->repository->findAll();

        if ('test' === $this->environment) {
            return $domains;
        }

        return $this->updateLocalDomains(domains: $domains);
    }

    public function createSenderEmailDomain(string $domain, string $service): SenderEmailDomain
    {
        $senderEmailDomain = (new SenderEmailDomain())->setService(service: $service)->setValue(value: $domain);

        if ('test' === $this->environment) {
            return $senderEmailDomain;
        }

        if (ExternalServiceConfiguration::MAILER_MAILJET === $service) {
            $senderEmailDomain = $this->mailjetClient->createSenderDomain(domain: $senderEmailDomain);
        } else {
            $senderEmailDomain = $this->mandrillClient->createSenderDomain(domain: $senderEmailDomain);
        }

        return $senderEmailDomain;
    }

    private function updateLocalDomains(array $domains): array
    {
        $hasChange = false;
        foreach ($domains as $domain) {
            if ($this->updateDomain(domain: $domain)) {
                $hasChange = true;
            }
        }

        if ($hasChange) {
            $this->em->flush();
        }

        return $domains;
    }

    private function updateDomain(SenderEmailDomain $domain): bool
    {
        $serviceDomain = self::getMatchingServiceDomain(domain: $domain);
        if ($serviceDomain && self::updateDomainFromService(domain: $domain, serviceDomain: $serviceDomain)) {
            return true;
        }

        return false;
    }

    private static function updateDomainFromService(
        SenderEmailDomain $domain,
        SenderEmailDomain $serviceDomain
    ): bool {
        $domain->setTxtKey(txtKey: $serviceDomain->getTxtKey());
        $domain->setTxtValue(txtValue: $serviceDomain->getTxtValue());
        $domain->setTxtValidation(txtValidation: $serviceDomain->getTxtValidation());
        if (self::hasChangeInValidation(domain: $domain, serviceDomain: $serviceDomain)) {
            $domain->setDkimValidation(dkimValidation: $serviceDomain->getDkimValidation());
            $domain->setSpfValidation(spfValidation: $serviceDomain->getSpfValidation());

            return true;
        }

        return false;
    }

    private function getMatchingServiceDomain(SenderEmailDomain $domain): ?SenderEmailDomain
    {
        if (ExternalServiceConfiguration::MAILER_MANDRILL === $domain->getService()) {
            return $this->mandrillClient->getSenderEmailDomain(domain: $domain);
        }

        return $this->mailjetClient->getSenderEmailDomain(domain: $domain->getValue());
    }

    private static function hasChangeInValidation(
        SenderEmailDomain $domain,
        SenderEmailDomain $serviceDomain
    ): bool {
        return $domain->getSpfValidation() !== $serviceDomain->getSpfValidation()
            || $domain->getDkimValidation() !== $serviceDomain->getDkimValidation();
    }
}
