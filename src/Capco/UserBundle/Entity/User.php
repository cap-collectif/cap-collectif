<?php

namespace Capco\UserBundle\Entity;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Elasticsearch\IndexableInterface;
use Capco\AppBundle\Entity\EmailingCampaignUser;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Interfaces\ProjectOwner;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalSupervisor;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Entity\UserArchive;
use Capco\AppBundle\Entity\UserGroup;
use Capco\AppBundle\Entity\UserNotificationsConfiguration;
use Capco\AppBundle\Entity\UserPhoneVerificationSms;
use Capco\AppBundle\Enum\ContributorsRole;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Traits\ContributorTrait;
use Capco\AppBundle\Traits\TimestampableTrait;
use Capco\AppBundle\Traits\User\UserSSOTrait;
use Capco\AppBundle\Utils\Canonicalizer;
use Capco\Capco\Facade\EntityInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserInterface as RealUserInterface;
use Symfony\Component\Uid\Uuid;

class User implements Author, EntityInterface, EquatableInterface, ContributorInterface, IndexableInterface, PasswordAuthenticatedUserInterface, ProjectOwner, UserInterface, \Serializable, \Stringable
{
    use ContributorTrait;
    use TimestampableTrait;
    use UserSSOTrait;

    final public const GENDER_OTHER = 'o';
    final public const GENDER_FEMALE = 'f';
    final public const GENDER_MALE = 'm';
    protected const SORT_ORDER_CREATED_AT = 0;
    protected const SORT_ORDER_CONTRIBUTIONS_COUNT = 1;

    public static $sortOrder = [
        'activity' => self::SORT_ORDER_CONTRIBUTIONS_COUNT,
        'date' => self::SORT_ORDER_CREATED_AT,
    ];
    public static $sortOrderLabels = [
        'activity' => 'user.index.sort.activity',
        'date' => 'opinion.sort.last',
    ];

    // Hack for ParticipantEdge
    public $registeredEvent;

    protected ?string $id = null;
    protected ?string $slug = null;

    protected ?string $username = null;
    protected ?string $usernameCanonical = null;
    protected ?string $email = null;
    protected ?string $emailCanonical = null;
    protected bool $enabled = false;
    protected ?string $salt = null;
    protected ?string $password = null;
    protected ?string $plainPassword = null;
    protected ?\DateTime $lastLogin = null;
    protected ?string $confirmationToken = null;
    protected ?\DateTime $passwordRequestedAt = null;

    /** @var string[] */
    protected array $roles = [];

    /**
     * @Gedmo\Timestampable(on="update")
     */
    protected ?\DateTimeInterface $updatedAt = null;
    protected ?string $website = null;
    protected ?string $biography = null;
    protected ?string $gender = null;

    // personal
    protected ?Media $media = null;
    protected ?string $birthPlace = null;

    // participations
    protected Collection $opinions;
    protected Collection $opinionVersions;
    protected Collection $comments;
    protected Collection $arguments;
    protected Collection $debateArguments;
    protected Collection $votes;
    protected Collection $sources;
    protected Collection $proposals;
    protected Collection $replies;

    // counters
    protected int $opinionVersionsCount = 0;
    protected int $argumentVotesCount = 0;
    protected int $proposalVotesCount = 0;
    protected int $opinionVersionVotesCount = 0;
    protected int $sourceVotesCount = 0;

    // account rights
    protected bool $locked = false;
    protected ?UserType $userType = null;
    protected bool $vip = false;
    // account security
    protected ?string $newEmailToConfirm = null;
    protected ?string $newEmailConfirmationToken = null;
    protected ?\DateTime $emailConfirmationSentAt = null;
    protected ?string $smsConfirmationCode = null;
    protected ?\DateTime $smsConfirmationSentAt = null;
    protected ?\DateTime $confirmedAccountAt = null;
    protected ?\DateTime $deletedAccountAt = null;
    protected bool $remindedAccountConfirmationAfter24Hours = false;

    // notifications
    protected Collection $followingContributions;
    protected UserNotificationsConfiguration $notificationsConfiguration;
    protected bool $consentExternalCommunication = false;
    protected bool $consentInternalCommunication = false;
    protected bool $subscribedToProposalNews = false;

    protected Collection $archives;
    protected Collection $responses;
    protected bool $profilePageIndexed = false;
    protected ?string $websiteUrl = null;
    protected ?array $openIdSessionsId = [];
    protected Collection $memberOfOrganizations;
    private Collection $userGroups;
    private ?string $resetPasswordToken = null;
    private ?UserIdentificationCode $userIdentificationCode = null;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProposalSupervisor", mappedBy="supervisor")
     */
    private Collection $supervisedProposals;

    private Collection $userPhoneVerificationSms;

    private Collection $starredResponses;

    private Collection $emailingCampaignUsers;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\Participant", mappedBy="user", cascade={"persist"})
     */
    private ?Participant $participant = null;

    private Collection $mediators;

    private ?\DateTime $magicLinkSentAt = null;

    private bool $consentPrivacyPolicy = false;

    private ?\DateTime $anonymizationReminderEmailSentAt = null;

    private ?\DateTime $anonymizationEligibilityAt = null;

    // Doctrine hydrates this value; reminder processing updates it directly in SQL.
    // @phpstan-ignore-next-line
    private ?string $anonymizationReminderMessageId = null;

    private ?string $anonymizationReminderEmailToken;

    private ?\DateTime $anonymizedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->roles = ['ROLE_USER'];
        $this->opinions = new ArrayCollection();
        $this->opinionVersions = new ArrayCollection();
        $this->responses = new ArrayCollection();
        $this->comments = new ArrayCollection();
        $this->arguments = new ArrayCollection();
        $this->debateArguments = new ArrayCollection();
        $this->votes = new ArrayCollection();
        $this->sources = new ArrayCollection();
        $this->proposals = new ArrayCollection();
        $this->replies = new ArrayCollection();
        $this->userGroups = new ArrayCollection();
        $this->followingContributions = new ArrayCollection();
        $this->notificationsConfiguration = new UserNotificationsConfiguration();
        $this->archives = new ArrayCollection();
        $this->supervisedProposals = new ArrayCollection();
        $this->userPhoneVerificationSms = new ArrayCollection();
        $this->starredResponses = new ArrayCollection();
        $this->memberOfOrganizations = new ArrayCollection();
        $this->emailingCampaignUsers = new ArrayCollection();
        $this->mediators = new ArrayCollection();
        $this->anonymizationReminderEmailToken = Uuid::v4()->toRfc4122();
    }

    public function __toString(): string
    {
        return $this->getUsername() ?: '-';
    }

    /** @return list<mixed> */
    public function __serialize(): array
    {
        // Keep the FOS session layout so existing security tokens remain readable.
        return [
            $this->password,
            $this->salt,
            $this->usernameCanonical,
            $this->username,
            $this->enabled,
            $this->id,
            $this->email,
            $this->emailCanonical,
        ];
    }

    /** @param list<mixed> $data */
    public function __unserialize(array $data): void
    {
        [
            $this->password,
            $this->salt,
            $this->usernameCanonical,
            $this->username,
            $this->enabled,
            $this->id,
            $this->email,
            $this->emailCanonical,
        ] = $data;
    }

    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }

    public function serialize(): string
    {
        return serialize(value: $this->__serialize());
    }

    public function unserialize(string $data): void
    {
        $this->__unserialize(data: unserialize(data: $data, options: ['allowed_classes' => false]));
    }

    public function preUpdate(): void
    {
        $this->updateCanonicalFields();
    }

    public function isAdminOrganization(): bool
    {
        foreach ($this->getMemberOfOrganizations()->toArray() as $memberOfOrganization) {
            if (OrganizationMemberRoleType::ADMIN === $memberOfOrganization->getRole()) {
                return true;
            }
        }

        return false;
    }

    public function isOrganizationMember(): bool
    {
        return $this->getMemberOfOrganizations()->count() > 0;
    }

    public function isMemberOfOrganization(Organization $organization): bool
    {
        foreach ($this->getMemberOfOrganizations() as $memberOrganization) {
            if ($memberOrganization->getOrganization() === $organization) {
                return true;
            }
        }

        return false;
    }

    public function hydrate(array $data): self
    {
        foreach ($data as $key => $value) {
            $setter = 'set' . ucfirst(string: $key);
            if ('id' === $key) {
                $this->id = $value;

                continue;
            }

            if (method_exists(object_or_class: $this, method: $setter) && null !== $value) {
                $this->{$setter}($value);
            }
        }

        return $this;
    }

    public function clearLastLogin(): void
    {
        $this->lastLogin = null;
    }

    // used as a lifecycleCallback
    public function sanitizePhoneNumber(): void
    {
        if ($this->phone) {
            $this->phone = '+' . preg_replace(pattern: '/\D/', replacement: '', subject: $this->phone);
        }
    }

    // Revoke sessions when credentials change or the account is deleted.
    public function isEqualTo(RealUserInterface $user): bool
    {
        return $user instanceof self
            && $this->id === $user->getId()
            && $this->password === $user->getPassword()
            && $this->salt === $user->getSalt()
            && null === $user->getDeletedAccountAt();
    }

    public function addResponse(AbstractResponse $response): self
    {
        if (!$this->responses->contains(element: $response)) {
            $this->responses[] = $response;
            $response->setUser(user: $this);
        }

        return $this;
    }

    public function removeResponse(AbstractResponse $response): self
    {
        $this->responses->removeElement(element: $response);

        return $this;
    }

    public function getResponses(): Collection
    {
        return $this->responses;
    }

    public function addUserPhoneVerificationSms(UserPhoneVerificationSms $sms): self
    {
        if (!$this->userPhoneVerificationSms->contains(element: $sms)) {
            $this->userPhoneVerificationSms[] = $sms;
            $sms->setUser(user: $this);
        }

        return $this;
    }

    public function removeUserPhoneVerificationSms(UserPhoneVerificationSms $sms): self
    {
        $this->userPhoneVerificationSms->removeElement(element: $sms);

        return $this;
    }

    public function getUserPhoneVerificationSms(): Collection
    {
        return $this->userPhoneVerificationSms;
    }

    public function getResponsesArray(): iterable
    {
        return $this->responses->toArray();
    }

    public function setResponses(Collection $responses): self
    {
        $this->responses = $responses;
        foreach ($responses as $response) {
            $response->setUser($this);
        }

        return $this;
    }

    public function isLocked(): bool
    {
        return $this->locked;
    }

    public function setLocked(bool $value): self
    {
        $this->locked = $value;

        return $this;
    }

    public function getNewEmailToConfirm(): ?string
    {
        return $this->newEmailToConfirm;
    }

    public function setNewEmailToConfirm(?string $email = null): self
    {
        $this->newEmailToConfirm = $email;

        return $this;
    }

    public function getNewEmailConfirmationToken(): ?string
    {
        return $this->newEmailConfirmationToken;
    }

    public function setNewEmailConfirmationToken(?string $token = null): self
    {
        $this->newEmailConfirmationToken = $token;

        return $this;
    }

    public function getConfirmationToken(): ?string
    {
        return $this->confirmationToken;
    }

    public function setConfirmationToken(?string $confirmationToken): self
    {
        $this->confirmationToken = $confirmationToken;

        return $this;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;

        return $this;
    }

    public function getWebsiteUrl(): ?string
    {
        return $this->websiteUrl;
    }

    public function setWebsiteUrl(?string $websiteUrl): self
    {
        $this->websiteUrl = $websiteUrl;

        return $this;
    }

    public function setMedia(?Media $media = null): self
    {
        $this->media = $media;

        return $this;
    }

    public function getMedia(): ?Media
    {
        return $this->media;
    }

    public function getOpinions(): Collection
    {
        return $this->opinions;
    }

    public function getOpinionVersions(): Collection
    {
        return $this->opinionVersions;
    }

    public function getComments(): Collection
    {
        return $this->comments;
    }

    public function getArguments(): Collection
    {
        return $this->arguments;
    }

    public function getDebateArguments(): Collection
    {
        return $this->debateArguments;
    }

    public function getVotes(): Collection
    {
        return $this->votes;
    }

    public function getSources(): Collection
    {
        return $this->sources;
    }

    public function getProposals(): Collection
    {
        return $this->proposals;
    }

    public function getReplies(): Collection
    {
        return $this->replies;
    }

    public function getOpinionVersionsCount(): int
    {
        return $this->opinionVersionsCount;
    }

    public function setOpinionVersionsCount(int $opinionVersionsCount): void
    {
        $this->opinionVersionsCount = $opinionVersionsCount;
    }

    public function getProposalVotesCount(): int
    {
        return $this->proposalVotesCount;
    }

    public function setProposalVotesCount(int $proposalVotesCount): self
    {
        $this->proposalVotesCount = $proposalVotesCount;

        return $this;
    }

    public function getOpinionVersionVotesCount(): int
    {
        return $this->opinionVersionVotesCount;
    }

    public function setOpinionVersionVotesCount(int $opinionVersionVotesCount): void
    {
        $this->opinionVersionVotesCount = $opinionVersionVotesCount;
    }

    public function getSourceVotesCount(): int
    {
        return $this->sourceVotesCount;
    }

    public function setSourceVotesCount(int $sourceVotesCount): void
    {
        $this->sourceVotesCount = $sourceVotesCount;
    }

    public function getArgumentVotesCount(): int
    {
        return $this->argumentVotesCount;
    }

    public function setArgumentVotesCount(int $argumentVotesCount): void
    {
        $this->argumentVotesCount = $argumentVotesCount;
    }

    public function setVotes(Collection $votes): self
    {
        $this->votes = $votes;

        return $this;
    }

    public function setProposals(Collection $proposals): self
    {
        $this->proposals = $proposals;

        return $this;
    }

    public function setOpinions(Collection $opinions): self
    {
        $this->opinions = $opinions;

        return $this;
    }

    public function setOpinionVersions(Collection $versions): self
    {
        $this->opinionVersions = $versions;

        return $this;
    }

    public function setComments(Collection $comments): self
    {
        $this->comments = $comments;

        return $this;
    }

    public function setArguments(Collection $arguments): self
    {
        $this->arguments = $arguments;

        return $this;
    }

    public function setDebateArguments(Collection $debateArguments): self
    {
        $this->debateArguments = $debateArguments;

        return $this;
    }

    public function setSources(Collection $sources): self
    {
        $this->sources = $sources;

        return $this;
    }

    public function setReplies(Collection $replies): self
    {
        $this->replies = $replies;

        return $this;
    }

    public function getUserType(): ?UserType
    {
        return $this->userType;
    }

    public function setUserType(?UserType $userType = null): self
    {
        $this->userType = $userType;

        return $this;
    }

    public function isVip(): bool
    {
        return $this->vip;
    }

    public function setVip(bool $vip): self
    {
        $this->vip = $vip;

        return $this;
    }

    public function getEmailConfirmationSentAt(): ?\DateTime
    {
        return $this->emailConfirmationSentAt;
    }

    public function setEmailConfirmationSentAt(?\DateTime $date = null): self
    {
        $this->emailConfirmationSentAt = $date;

        return $this;
    }

    public function getDeletedAccountAt(): ?\DateTime
    {
        return $this->deletedAccountAt;
    }

    public function setDeletedAccountAt(\DateTime $date): self
    {
        $this->deletedAccountAt = $date;

        return $this;
    }

    public function getConfirmedAccountAt(): ?\DateTime
    {
        return $this->confirmedAccountAt;
    }

    public function setConfirmedAccountAt(?\DateTime $confirmedAccountAt = null): self
    {
        $this->confirmedAccountAt = $confirmedAccountAt;

        return $this;
    }

    public function getSmsConfirmationSentAt(): ?\DateTime
    {
        return $this->smsConfirmationSentAt;
    }

    public function setSmsConfirmationSentAt(?\DateTime $date = null): self
    {
        $this->smsConfirmationSentAt = $date;

        return $this;
    }

    public function getSmsConfirmationCode(): ?string
    {
        return $this->smsConfirmationCode;
    }

    public function setSmsConfirmationCode(?string $code = null): self
    {
        $this->smsConfirmationCode = $code;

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

    public function getSupervisedProposals(): iterable
    {
        return $this->supervisedProposals->map(
            func: static fn (ProposalSupervisor $supervisor) => $supervisor->getProposal()
        );
    }

    public function getAllowedProposalAsDecisionMaker(): iterable
    {
        return $this->proposals->map(
            func: static fn (Proposal $proposal) => $proposal->getProposalDecisionMaker()
        );
    }

    public function addSupervisedProposal(ProposalSupervisor $proposalSupervisor): self
    {
        if (!$this->supervisedProposals->contains(element: $proposalSupervisor)) {
            $this->supervisedProposals[] = $proposalSupervisor;
            $proposalSupervisor->setAssignedBy(assignedBy: $this);
        }

        return $this;
    }

    public function removeProposalSupervisor(ProposalSupervisor $proposalSupervisor): self
    {
        if ($this->supervisedProposals->contains(element: $proposalSupervisor)) {
            $this->supervisedProposals->removeElement(element: $proposalSupervisor);
            // set the owning side to null (unless already changed)
            if ($proposalSupervisor->getAssignedBy() === $this) {
                $proposalSupervisor->setAssignedBy(assignedBy: null);
            }
        }

        return $this;
    }

    public function clearProposalSupervised(): self
    {
        foreach ($this->getSupervisedProposals() as $supervisedProposal) {
            $this->removeProposalSupervisor(proposalSupervisor: $supervisedProposal);
        }

        return $this;
    }

    public function isEmailConfirmed(): bool
    {
        return null === $this->confirmationToken;
    }

    public function getFullname(): string
    {
        return sprintf('%s %s', $this->getFirstname(), $this->getLastname());
    }

    /**
     * @return array<string, string>
     */
    public static function getGenderList(): array
    {
        return [
            self::GENDER_FEMALE => 'gender.female',
            self::GENDER_MALE => 'gender.male',
            self::GENDER_OTHER => 'gender.other',
        ];
    }

    public function getContributions(): array
    {
        $types = [
            $this->getOpinions(),
            $this->getOpinionVersions(),
            $this->getVotes(),
            $this->getComments(),
            $this->getArguments(),
            $this->getDebateArguments(),
            $this->getSources(),
            $this->getProposals(),
            $this->getReplies(),
        ];

        $contributions = [];
        foreach ($types as $type) {
            foreach ($type as $contribution) {
                $contributions[] = $contribution;
            }
        }

        return $contributions;
    }

    public function getUserIdentifier(): string
    {
        return $this->email ?: (null !== $this->id ? 'user:' . $this->id : '');
    }

    // TODO: Harmonize anonymization flows and consistently populate deletedAccountAt and anonymizedAt.
    // Manual/API and CSV anonymization currently set only deletedAccountAt, while automated flows set both timestamps.
    public function isAnonymized(): bool
    {
        return null !== $this->deletedAccountAt || null !== $this->anonymizedAt;
    }

    public function setUsername(?string $username): self
    {
        $this->username = $username;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function getUniqueIdentifier(): string
    {
        return $this->slug;
    }

    public function getDisplayName(): string
    {
        return $this->username ?: 'Utilisateur sans nom';
    }

    public function hasRole(string $role): bool
    {
        return \in_array(needle: strtoupper(string: $role), haystack: $this->getRoles(), strict: true);
    }

    public function getRoles(): array
    {
        $roles = $this->roles;

        // we need to make sure to have at least one role
        $roles[] = ContributorsRole::ROLE_USER;

        return array_values(array: array_unique(array: $roles));
    }

    /** @param string[] $roles */
    public function setRoles(array $roles): self
    {
        $this->roles = [];

        foreach ($roles as $role) {
            $this->addRole(role: $role);
        }

        return $this;
    }

    public function addRole(string $role): self
    {
        $role = strtoupper(string: $role);

        if (!\in_array(needle: $role, haystack: $this->roles, strict: true)) {
            $this->roles[] = $role;
        }

        return $this;
    }

    public function removeRole(string $role): self
    {
        $role = strtoupper(string: $role);
        if (\in_array(needle: $role, haystack: $this->roles, strict: true)) {
            $this->roles = array_diff($this->roles, [$role]); // this will remove all occurences of $role
        }

        return $this;
    }

    /** @return string[] */
    public function getRealRoles(): array
    {
        return $this->roles;
    }

    /** @param string[] $roles */
    public function setRealRoles(array $roles): self
    {
        $this->setRoles(roles: $roles);

        return $this;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(role: UserRole::ROLE_SUPER_ADMIN);
    }

    public function isMediator(): bool
    {
        return $this->hasRole(role: UserRole::ROLE_MEDIATOR);
    }

    public function isProjectAdmin(): bool
    {
        return $this->hasRole(role: UserRole::ROLE_PROJECT_ADMIN) || $this->isAdmin();
    }

    /**
     * Tell if user has role admin or super admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(role: UserRole::ROLE_ADMIN) || $this->hasRole(role: UserRole::ROLE_SUPER_ADMIN);
    }

    public function isShieldAuthorizedUser(): bool
    {
        return $this->hasRole(role: UserRole::ROLE_SHIELD_AUTHORIZED_USER) || $this->isAdmin();
    }

    public function isOnlyProjectAdmin(): bool
    {
        return $this->isProjectAdmin() && !$this->isAdmin();
    }

    public function isOnlyUser(): bool
    {
        return !$this->isProjectAdmin();
    }

    public function isEvaluerOnLegacyTool(): bool
    {
        foreach ($this->userGroups as $userGroup) {
            if ($userGroup->getGroup()->isEvaluating()) {
                return true;
            }
        }

        return false;
    }

    public function isProfilePageIndexed(): bool
    {
        return $this->profilePageIndexed;
    }

    public function setProfilePageIndexed(bool $profilePageIndexed): void
    {
        $this->profilePageIndexed = $profilePageIndexed;
    }

    public function getNotificationsConfiguration(): UserNotificationsConfiguration
    {
        return $this->notificationsConfiguration;
    }

    public function setNotificationsConfiguration(
        UserNotificationsConfiguration $notificationsConfiguration
    ): self {
        $this->notificationsConfiguration = $notificationsConfiguration;

        return $this;
    }

    public function getSubscribedToProposalNews(): bool
    {
        return $this->subscribedToProposalNews;
    }

    public function isSubscribedToProposalNews(): bool
    {
        return $this->subscribedToProposalNews;
    }

    public function setSubscribedToProposalNews(bool $subscribedToProposalNews): self
    {
        $this->subscribedToProposalNews = $subscribedToProposalNews;

        return $this;
    }

    public function isConsentExternalCommunication(): bool
    {
        return $this->consentExternalCommunication;
    }

    public function setConsentExternalCommunication(bool $consentExternalCommunication): self
    {
        $this->consentExternalCommunication = $consentExternalCommunication;

        return $this;
    }

    public function isConsentInternalCommunication(): bool
    {
        return $this->consentInternalCommunication;
    }

    public function setConsentInternalCommunication(bool $consentInternalCommunication): self
    {
        $this->consentInternalCommunication = $consentInternalCommunication;

        return $this;
    }

    public function getUserGroups(): Collection
    {
        return $this->userGroups;
    }

    /**
     * https://github.com/cap-collectif/platform/pull/5877#discussion_r213009730.
     */
    public function getUserGroupIds(): array
    {
        $userGroups = $this->getUserGroups()->toArray();
        $userGroupsId = [];

        foreach ($userGroups as $userGroup) {
            $userGroupsId[] = $userGroup->getGroup()->getId();
        }

        return $userGroupsId;
    }

    public function setUserGroups(Collection $userGroups): self
    {
        $this->userGroups = $userGroups;

        return $this;
    }

    public function addUserGroup(UserGroup $userGroup): self
    {
        if (!$this->userGroups->contains(element: $userGroup)) {
            $this->userGroups->add($userGroup);
        }

        return $this;
    }

    public function removeUserGroup(UserGroup $userGroup): self
    {
        $this->userGroups->removeElement(element: $userGroup);

        return $this;
    }

    public function getFollowingContributions(): Collection
    {
        return $this->followingContributions;
    }

    public function addFollowingContribution(Follower $followingContribution): self
    {
        if (!$this->followingContributions->contains(element: $followingContribution)) {
            $this->followingContributions->add($followingContribution);
        }

        return $this;
    }

    public function removeFollowingContribution(Follower $followingContribution): self
    {
        $this->followingContributions->removeElement(element: $followingContribution);

        return $this;
    }

    public function setFollowingContributions(Collection $followingContributions): self
    {
        $this->followingContributions = $followingContributions;

        return $this;
    }

    public function isIndexable(): bool
    {
        return true;
    }

    public static function getElasticsearchPriority(): int
    {
        return 100;
    }

    public static function getElasticsearchTypeName(): string
    {
        return 'user';
    }

    /**
     * @return list<string>
     */
    public static function getElasticsearchSerializationGroups(): array
    {
        return ['Elasticsearch'];
    }

    public function addArchive(UserArchive $archive): self
    {
        if (!$this->archives->contains(element: $archive)) {
            $this->archives->add($archive);
        }

        $archive->setUser(user: $this);

        return $this;
    }

    public function getArchives(): Collection
    {
        return $this->archives;
    }

    public function setArchives(Collection $archives): self
    {
        $this->archives = $archives;

        return $this;
    }

    public function removeArchive(UserArchive $archive): self
    {
        $this->archives->removeElement(element: $archive);

        return $this;
    }

    public function getRemindedAccountConfirmationAfter24Hours(): bool
    {
        return $this->remindedAccountConfirmationAfter24Hours;
    }

    public function setRemindedAccountConfirmationAfter24Hours(
        bool $remindedAccountConfirmationAfter24Hours
    ): self {
        $this->remindedAccountConfirmationAfter24Hours = $remindedAccountConfirmationAfter24Hours;

        return $this;
    }

    /**
     * We overide sonata's BaseUser hook.
     *
     * Hook on pre-persist operations.
     */
    public function prePersist(): void
    {
        if (!$this->createdAt) {
            $this->createdAt = new \DateTime();
        }
        $this->updateCanonicalFields();
    }

    public function setResetPasswordToken(?string $token): self
    {
        $this->resetPasswordToken = $token;

        return $this;
    }

    public function getResetPasswordToken(): ?string
    {
        return $this->resetPasswordToken;
    }

    public function getBirthPlace(): ?string
    {
        return $this->birthPlace;
    }

    public function setBirthPlace(?string $birthPlace): self
    {
        $this->birthPlace = $birthPlace;

        return $this;
    }

    public function hasPassword(): bool
    {
        return null !== $this->password;
    }

    public function getUserIdentificationCode(): ?UserIdentificationCode
    {
        return $this->userIdentificationCode;
    }

    public function setUserIdentificationCode(?UserIdentificationCode $userIdentificationCode): self
    {
        $this->userIdentificationCode = $userIdentificationCode;

        return $this;
    }

    public function getUserIdentificationCodeValue(): ?string
    {
        return $this->userIdentificationCode?->getIdentificationCode();
    }

    public function getOpenIdSessionsId(): array
    {
        return $this->openIdSessionsId;
    }

    public function getSessionFromOpenIdSessionId(string $openIdSID): ?string
    {
        if ($this->hasOpenIdSession(openIdSID: $openIdSID)) {
            return $this->openIdSessionsId[$openIdSID];
        }

        return null;
    }

    public function setOpenIdSessionsId(array $openIdSessionsId): self
    {
        $this->openIdSessionsId = $openIdSessionsId;

        return $this;
    }

    public function hasOpenIdSession(?string $openIdSID): bool
    {
        if (!$openIdSID) {
            return false;
        }

        return isset($this->openIdSessionsId[$openIdSID]);
    }

    public function addOpenIdSessionId(string $openIdSessionId, string $sessionId): self
    {
        if (!$this->hasOpenIdSession(openIdSID: $openIdSessionId)) {
            $this->openIdSessionsId[$openIdSessionId] = $sessionId;
        }

        return $this;
    }

    public function removeOpenIdSession(string $openIdSID): self
    {
        if ($this->hasOpenIdSession(openIdSID: $openIdSID)) {
            unset($this->openIdSessionsId[$openIdSID]);
        }

        return $this;
    }

    public function removeOpenIdSessionFromUserSession(string $session): self
    {
        if (\in_array(needle: $session, haystack: $this->openIdSessionsId)) {
            $sessions = array_flip(array: $this->openIdSessionsId);
            $openIdSessionId = $sessions[$session];
            $this->removeOpenIdSession(openIdSID: $openIdSessionId);
        }

        return $this;
    }

    public function getStarredResponses(): Collection
    {
        return $this->starredResponses;
    }

    public function addStarredResponse(AbstractResponse $response): self
    {
        if (!$this->starredResponses->contains(element: $response)) {
            $this->starredResponses[] = $response;
            $response->addStarCrafter(starCrafter: $this);
        }

        return $this;
    }

    public function removeStarredResponse(AbstractResponse $response): self
    {
        if ($this->starredResponses->removeElement(element: $response)) {
            $response->removeStarCrafter(starCrafter: $this);
        }

        return $this;
    }

    public function getMemberOfOrganizations(): Collection
    {
        return $this->memberOfOrganizations;
    }

    public function addMemberOfOrganization(OrganizationMember $organizationMember): self
    {
        if (!$this->memberOfOrganizations->contains(element: $organizationMember)) {
            $this->memberOfOrganizations->add($organizationMember);
        }

        return $this;
    }

    public function removeMemberOfOrganization(OrganizationMember $organizationMember): self
    {
        $this->memberOfOrganizations->removeElement(element: $organizationMember);

        return $this;
    }

    public function setMemberOfOrganizations(Collection $memberOfOrganizations): self
    {
        $this->memberOfOrganizations = $memberOfOrganizations;

        return $this;
    }

    public function removeOrganization(Organization $organization): array
    {
        return $this->getMemberOfOrganizations()
            ->map(func: function (OrganizationMember $organizationMember) use ($organization) {
                if ($organizationMember->getOrganization() === $organization) {
                    $this->memberOfOrganizations->removeElement(element: $organizationMember);
                }
            })
            ->toArray()
        ;
    }

    public function confirmAccount(): void
    {
        $this->setConfirmationToken(confirmationToken: null);
        $now = (new \DateTime())->format(format: 'Y-m-d');
        $this->setConfirmedAccountAt(confirmedAccountAt: new \DateTime(datetime: $now));
    }

    public function getOrganizationId(): ?string
    {
        $organization = $this->getOrganization();

        if (!$organization) {
            return null;
        }

        return GlobalId::toGlobalId(
            type: 'Organization',
            id: $organization->getId()
        );
    }

    public function getOrganization(): ?Organization
    {
        if ($this->getMemberOfOrganizations()->isEmpty()) {
            return null;
        }

        return $this->getMemberOfOrganizations()
            ->first()
            ->getOrganization()
        ;
    }

    public function getEmailingCampaignUsers(): Collection
    {
        return $this->emailingCampaignUsers;
    }

    public function addEmailingCampaignUser(EmailingCampaignUser $emailingCampaignUser): self
    {
        if (!$this->emailingCampaignUsers->contains(element: $emailingCampaignUser)) {
            $this->emailingCampaignUsers[] = $emailingCampaignUser;
            $emailingCampaignUser->setUser(user: $this);
        }

        return $this;
    }

    public function removeEmailingCampaignUser(EmailingCampaignUser $emailingCampaignUser): self
    {
        if ($this->emailingCampaignUsers->removeElement(element: $emailingCampaignUser)
            && $emailingCampaignUser->getUser() === $this
        ) {
            $emailingCampaignUser->setUser(user: null);
        }

        return $this;
    }

    public function getParticipant(): ?Participant
    {
        return $this->participant;
    }

    public function setParticipant(?Participant $participant): self
    {
        $this->participant = $participant;

        return $this;
    }

    /**
     * @return Collection<int, Mediator>
     */
    public function getMediators(): Collection
    {
        return $this->mediators;
    }

    public function addMediator(Mediator $mediator): self
    {
        if (!$this->mediators->contains(element: $mediator)) {
            $this->mediators[] = $mediator;
            $mediator->setMediator($this);
        }

        return $this;
    }

    public function removeMediator(Mediator $mediator): self
    {
        if ($this->mediators->removeElement(element: $mediator) && $mediator->getMediator() === $this) {
            $mediator->setMediator(null);
        }

        return $this;
    }

    public function getShowName(): ?string
    {
        return $this->getUsername();
    }

    public function getMagicLinkSentAt(): ?\DateTime
    {
        return $this->magicLinkSentAt;
    }

    public function setMagicLinkSentAt(?\DateTime $magicLinkSentAt): self
    {
        $this->magicLinkSentAt = $magicLinkSentAt;

        return $this;
    }

    public function isConsentPrivacyPolicy(): bool
    {
        return $this->consentPrivacyPolicy;
    }

    public function setConsentPrivacyPolicy(bool $consentPrivacyPolicy): self
    {
        $this->consentPrivacyPolicy = $consentPrivacyPolicy;

        return $this;
    }

    public function hasBackOfficeAccess(): bool
    {
        return $this->isOrganizationMember() || $this->hasRole(role: UserRole::ROLE_PROJECT_ADMIN) || $this->hasRole(role: UserRole::ROLE_ADMIN) || $this->hasRole(role: UserRole::ROLE_SUPER_ADMIN);
    }

    public function canBeAppLoggedBy(): bool
    {
        return $this->isOrganizationMember() || $this->hasRole(role: UserRole::ROLE_PROJECT_ADMIN) || $this->hasRole(role: UserRole::ROLE_ADMIN);
    }

    public function getAnonymizationReminderEmailSentAt(): ?\DateTime
    {
        return $this->anonymizationReminderEmailSentAt;
    }

    public function setAnonymizationReminderEmailSentAt(?\DateTime $anonymizationReminderEmailSentAt): self
    {
        $this->anonymizationReminderEmailSentAt = $anonymizationReminderEmailSentAt;

        return $this;
    }

    public function getAnonymizationEligibilityAt(): ?\DateTime
    {
        return $this->anonymizationEligibilityAt;
    }

    public function setAnonymizationEligibilityAt(?\DateTime $anonymizationEligibilityAt): self
    {
        $this->anonymizationEligibilityAt = $anonymizationEligibilityAt;

        return $this;
    }

    public function getAnonymizationReminderEmailToken(): ?string
    {
        return $this->anonymizationReminderEmailToken;
    }

    public function setAnonymizationReminderEmailToken(?string $anonymizationReminderEmailToken): self
    {
        $this->anonymizationReminderEmailToken = $anonymizationReminderEmailToken;

        return $this;
    }

    public function getAnonymizedAt(): ?\DateTime
    {
        return $this->anonymizedAt;
    }

    public function setAnonymizedAt(?\DateTime $anonymizedAt): self
    {
        $this->anonymizedAt = $anonymizedAt;

        return $this;
    }

    public function getBiography(): ?string
    {
        return $this->biography;
    }

    public function setBiography(?string $biography): self
    {
        $this->biography = $biography;

        return $this;
    }

    public function getGender(): ?string
    {
        return $this->gender;
    }

    public function setGender(?string $gender): self
    {
        $this->gender = $gender;

        return $this;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): self
    {
        $this->website = $website;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail($email): self
    {
        $previousEmail = $this->email;
        $this->email = $email;

        if ($email !== $previousEmail) {
            $this->resetAnonymizationReminder();
        }

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): self
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function getSalt(): ?string
    {
        // Bcrypt doesn't use a separate salt, but we keep this for compatibility
        // with existing password hashes
        return $this->salt;
    }

    public function setSalt(?string $salt): self
    {
        $this->salt = $salt;

        return $this;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;

        return $this;
    }

    public function getEmailCanonical(): ?string
    {
        return $this->emailCanonical;
    }

    public function setEmailCanonical(?string $emailCanonical): self
    {
        $this->emailCanonical = $emailCanonical;

        return $this;
    }

    public function getUsernameCanonical(): ?string
    {
        return $this->usernameCanonical;
    }

    public function setUsernameCanonical(?string $usernameCanonical): self
    {
        $this->usernameCanonical = $usernameCanonical;

        return $this;
    }

    public function getLastLogin(): ?\DateTime
    {
        return $this->lastLogin;
    }

    public function setLastLogin(?\DateTime $lastLogin): self
    {
        $previousLogin = $this->lastLogin;
        $this->lastLogin = $lastLogin;

        if (null !== $lastLogin && (null === $previousLogin || $lastLogin > $previousLogin)) {
            $this->resetAnonymizationReminder();
        }

        return $this;
    }

    public function getPasswordRequestedAt(): ?\DateTime
    {
        return $this->passwordRequestedAt;
    }

    public function setPasswordRequestedAt(?\DateTime $passwordRequestedAt): self
    {
        $this->passwordRequestedAt = $passwordRequestedAt;

        return $this;
    }

    /**
     * @throws \Exception
     */
    public function isPasswordRequestNonExpired(int $ttl): bool
    {
        if (null === $this->passwordRequestedAt) {
            return false;
        }

        $expiresAt = clone $this->passwordRequestedAt;
        $expiresAt->add(interval: new \DateInterval(duration: sprintf('PT%dS', $ttl)));

        return $expiresAt >= new \DateTime();
    }

    private function updateCanonicalFields(): void
    {
        $this->emailCanonical = Canonicalizer::canonicalizeString(string: $this->email);
        $this->usernameCanonical = Canonicalizer::canonicalizeString(string: $this->username);
    }

    private function resetAnonymizationReminder(): void
    {
        if ($this->isAnonymized()) {
            return;
        }

        $this->anonymizationReminderEmailSentAt = null;
        $this->anonymizationEligibilityAt = null;
        $this->anonymizationReminderMessageId = null;
        if (null === $this->anonymizationReminderEmailToken && '' !== $this->getEmail()) {
            $this->anonymizationReminderEmailToken = Uuid::v4()->toRfc4122();
        }
    }
}
