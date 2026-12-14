<?php

namespace Capco\AppBundle\Entity;

use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Traits\PositionableTrait;
use Capco\AppBundle\Traits\UuidTrait;
use Capco\Capco\Facade\EntityInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Table(name="requirement")
 *
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\RequirementRepository")
 *
 * @Assert\Expression("!this.isOptional() or this.canBeOptional()", message="This information cannot be optional.")
 */
class Requirement implements EntityInterface
{
    use PositionableTrait;
    use UuidTrait;

    public const CHECKBOX = 'CHECKBOX';
    public const FIRSTNAME = 'FIRSTNAME';
    public const USAGE_FIRSTNAME = 'USAGE_FIRSTNAME';
    public const USAGE_LASTNAME = 'USAGE_LASTNAME';
    public const LASTNAME = 'LASTNAME';
    public const PHONE = 'PHONE';
    public const DATE_OF_BIRTH = 'DATE_OF_BIRTH';
    public const POSTAL_ADDRESS = 'POSTAL_ADDRESS';
    public const IDENTIFICATION_CODE = 'IDENTIFICATION_CODE';
    public const PHONE_VERIFIED = 'PHONE_VERIFIED';
    public const FRANCE_CONNECT = 'FRANCE_CONNECT';
    public const EMAIL_VERIFIED = 'EMAIL_VERIFIED';
    public const ZIP_CODE = 'ZIP_CODE';
    public const SSO = 'SSO';
    public const CONSENT_PRIVACY_POLICY = 'CONSENT_PRIVACY_POLICY';

    public static array $types = [
        self::CONSENT_PRIVACY_POLICY,
        self::EMAIL_VERIFIED,
        self::CHECKBOX,
        self::FIRSTNAME,
        self::USAGE_FIRSTNAME,
        self::USAGE_LASTNAME,
        self::LASTNAME,
        self::PHONE,
        self::DATE_OF_BIRTH,
        self::POSTAL_ADDRESS,
        self::IDENTIFICATION_CODE,
        self::PHONE_VERIFIED,
        self::ZIP_CODE,
        self::FRANCE_CONNECT,
        self::SSO,
    ];

    public static array $requirementsLabels = [
        self::CHECKBOX => 'check-box',
        self::FIRSTNAME => 'form.label_firstname',
        self::LASTNAME => 'group.title',
        self::PHONE => 'mobile-phone',
        self::DATE_OF_BIRTH => 'form.label_date_of_birth',
        self::POSTAL_ADDRESS => 'admin.fields.event.address',
        self::IDENTIFICATION_CODE => 'identification_code',
        self::PHONE_VERIFIED => 'verify.number.sms',
        self::FRANCE_CONNECT => 'france_connect',
        self::SSO => 'SSO',
        self::EMAIL_VERIFIED => 'verify.email',
        self::ZIP_CODE => 'user.register.zipcode',
    ];

    /**
     * @var array|string[]
     */
    public static array $PRIORITIZED_REQUIREMENTS = [self::EMAIL_VERIFIED, self::PHONE, self::PHONE_VERIFIED];

    /**
     * @ORM\Column(name="type", type="string")
     *
     * @Assert\NotNull()
     */
    private ?string $type = self::CHECKBOX;

    /**
     * @ORM\Column(name="label", type="string", nullable=true)
     */
    private ?string $label = null;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\Steps\AbstractStep", inversedBy="requirements")
     *
     * @ORM\JoinColumn(name="step_id", referencedColumnName="id", nullable=false)
     */
    private AbstractStep $step;

    /**
     * @ORM\Column(name="optional", type="boolean", options={"default": false})
     */
    private bool $optional = false;

    public function isOptional(): bool
    {
        return $this->optional || $this->isUsageName();
    }

    public function setOptional(bool $optional): self
    {
        $this->optional = $optional;

        return $this;
    }

    public function canBeOptional(): bool
    {
        return \in_array(needle: $this->type, haystack: [self::FIRSTNAME, self::LASTNAME, self::DATE_OF_BIRTH, self::POSTAL_ADDRESS, self::ZIP_CODE, self::CHECKBOX, self::USAGE_FIRSTNAME, self::USAGE_LASTNAME], strict: true);
    }

    public function isUsageName(): bool
    {
        return \in_array(needle: $this->type, haystack: [self::USAGE_FIRSTNAME, self::USAGE_LASTNAME], strict: true);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getStep(): AbstractStep
    {
        return $this->step;
    }

    public function setStep(AbstractStep $step): self
    {
        $this->step = $step;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label = null): self
    {
        $this->label = $label;

        return $this;
    }

    public function getOptionalSkipKey(): string
    {
        return match ($this->type) {
            self::CHECKBOX => self::CHECKBOX . ':' . $this->id,
            default => $this->type,
        };
    }
}
