<?php

namespace Capco\UserBundle\FranceConnect;

trait FranceConnectUserTrait
{
    protected ?string $franceConnectId = null;
    protected ?string $franceConnectAccessToken = null;
    protected ?string $franceConnectIdToken = null;

    /** @var null|list<string> */
    protected ?array $franceConnectData = null;
    protected bool $isFranceConnectAccount = false;

    /** @return list<string> */
    public function getFranceConnectData(): array
    {
        return $this->franceConnectData ?? [];
    }

    /** @param null|list<string> $franceConnectData */
    public function setFranceConnectData(?array $franceConnectData): self
    {
        $this->franceConnectData = $franceConnectData;

        return $this;
    }

    public function setFranceConnectId(?string $franceConnectId = null): self
    {
        $this->franceConnectId = $franceConnectId;

        return $this;
    }

    public function getFranceConnectId(): ?string
    {
        return $this->franceConnectId;
    }

    public function setFranceConnectAccessToken(?string $accessToken = null): self
    {
        $this->franceConnectAccessToken = $accessToken;

        return $this;
    }

    public function getFranceConnectIdToken(): ?string
    {
        return $this->franceConnectIdToken;
    }

    public function setFranceConnectIdToken(?string $franceConnectIdToken): self
    {
        $this->franceConnectIdToken = $franceConnectIdToken;

        return $this;
    }

    public function getFranceConnectAccessToken(): ?string
    {
        return $this->franceConnectAccessToken;
    }

    public function isFranceConnectAccount(): bool
    {
        return null !== $this->franceConnectAccessToken;
    }
}
