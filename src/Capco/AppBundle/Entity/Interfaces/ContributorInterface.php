<?php

namespace Capco\AppBundle\Entity\Interfaces;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Security\UserIdentificationCode;

interface ContributorInterface
{
    /**
     * @return null|string
     */
    public function getEmail();

    /**
     * @param null|string $email
     */
    public function setEmail($email);

    public function getUsageFirstname(): ?string;

    public function setUsageFirstname(?string $usageFirstname): self;

    public function getUsageLastname(): ?string;

    public function setUsageLastname(?string $usageLastname): self;

    public function getLastname(): ?string;

    public function setLastname(?string $lastname): self;

    public function getFirstname(): ?string;

    public function setFirstname(?string $firstname): self;

    public function getPhone(): ?string;

    public function setPhone(?string $phone): self;

    public function getDateOfBirth(): ?\DateTimeInterface;

    public function setDateOfBirth(?\DateTimeInterface $dateOfBirth): self;

    public function isPhoneConfirmed(): bool;

    public function setPhoneConfirmed(bool $phoneConfirmed): self;

    public function getUserIdentificationCode(): ?UserIdentificationCode;

    public function setUserIdentificationCode(?UserIdentificationCode $userIdentificationCode): self;

    public function getUserIdentificationCodeValue(): ?string;

    public function getShowName(): ?string;

    public function getLocale(): ?string;

    public function setLocale(?string $locale): self;

    public function getZipCode(): ?string;

    public function isEmailConfirmed(): bool;

    public function getUsername(): ?string;

    public function isAnonymized(): bool;

    public function isConsentInternalCommunication(): bool;

    public function isConsentPrivacyPolicy(): bool;

    public function getMedia(): ?Media;

    /** @return list<string> */
    public function getSkippedOptionalRequirements(): array;

    public function skipOptionalRequirement(string $key): void;
}
