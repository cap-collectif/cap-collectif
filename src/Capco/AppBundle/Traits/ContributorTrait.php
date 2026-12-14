<?php

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Traits\User\UserAddressTrait;
use Doctrine\ORM\Mapping as ORM;

trait ContributorTrait
{
    use UserAddressTrait;

    /**
     * @ORM\Column(name="lastname", type="string", length=255, nullable=true)
     */
    private ?string $lastname = null;

    /**
     * @ORM\Column(name="firstname", type="string", length=255, nullable=true)
     */
    private ?string $firstname = null;

    /**
     * @ORM\Column(name="phone", type="string", length=255, nullable=true)
     */
    private ?string $phone = null;

    /**
     * @ORM\Column(name="date_of_birth", type="datetime", nullable=true)
     */
    private ?\DateTime $dateOfBirth = null;

    /**
     * @ORM\Column(name="phone_confirmed", type="boolean")
     */
    private bool $phoneConfirmed = false;

    /**
     * @ORM\Column(name="locale", type="string", length=255, nullable=true)
     */
    private ?string $locale = null;

    /**
     * @ORM\Column(name="usage_firstname", type="string", length=255, nullable=true)
     */
    private ?string $usageFirstname = null;

    /**
     * @ORM\Column(name="usage_lastname", type="string", length=255, nullable=true)
     */
    private ?string $usageLastname = null;

    /**
     * @var null|list<string>
     *
     * @ORM\Column(name="skipped_optional_requirements", type="json", nullable=true)
     */
    private ?array $skippedOptionalRequirements = null;

    public function getUsageFirstname(): ?string
    {
        return $this->usageFirstname;
    }

    public function setUsageFirstname(?string $usageFirstname): self
    {
        $this->usageFirstname = $usageFirstname;

        return $this;
    }

    public function getUsageLastname(): ?string
    {
        return $this->usageLastname;
    }

    public function setUsageLastname(?string $usageLastname): self
    {
        $this->usageLastname = $usageLastname;

        return $this;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(?string $lastname): self
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(?string $firstname): self
    {
        $this->firstname = $firstname;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): self
    {
        $this->phone = $phone;

        return $this;
    }

    public function getDateOfBirth(): ?\DateTimeInterface
    {
        return $this->dateOfBirth;
    }

    public function setDateOfBirth(?\DateTimeInterface $dateOfBirth): self
    {
        $this->dateOfBirth = $dateOfBirth;

        return $this;
    }

    public function isPhoneConfirmed(): bool
    {
        return $this->phoneConfirmed;
    }

    public function setPhoneConfirmed(bool $phoneConfirmed): self
    {
        $this->phoneConfirmed = $phoneConfirmed;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): self
    {
        $this->locale = $locale;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    /** @return list<string> */
    public function getSkippedOptionalRequirements(): array
    {
        return $this->skippedOptionalRequirements ?? [];
    }

    public function skipOptionalRequirement(string $key): void
    {
        $this->skippedOptionalRequirements = array_values(array: array_unique(array: [...$this->getSkippedOptionalRequirements(), $key]));
    }
}
