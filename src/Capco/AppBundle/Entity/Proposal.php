<?php

namespace Capco\AppBundle\Entity;

use Capco\AppBundle\Command\Service\ExportInterface\ExportableContributionInterface;
use Capco\AppBundle\DBAL\Enum\ProposalRevisionStateType;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Interfaces\ContributionInterface;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Interfaces\DisplayableInBOInterface;
use Capco\AppBundle\Entity\Interfaces\DraftableInterface;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Interfaces\SelfLinkableInterface;
use Capco\AppBundle\Entity\Interfaces\SoftDeleteable;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProposalFormObjectType;
use Capco\AppBundle\Enum\ProposalPublicationStatus;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\Model\CommentableInterface;
use Capco\AppBundle\Model\Contribution;
use Capco\AppBundle\Model\Publishable;
use Capco\AppBundle\Model\ReportableInterface;
use Capco\AppBundle\Traits\AddressableTrait;
use Capco\AppBundle\Traits\AuthorableTrait;
use Capco\AppBundle\Traits\BodyUsingJoditWysiwygTrait;
use Capco\AppBundle\Traits\CommentableWithoutCounterTrait;
use Capco\AppBundle\Traits\CompletionStatusTrait;
use Capco\AppBundle\Traits\DraftableTrait;
use Capco\AppBundle\Traits\FollowableTrait;
use Capco\AppBundle\Traits\HasResponsesTrait;
use Capco\AppBundle\Traits\ModerableTrait;
use Capco\AppBundle\Traits\NullableTextableTrait;
use Capco\AppBundle\Traits\PublishableTrait;
use Capco\AppBundle\Traits\ReferenceTrait;
use Capco\AppBundle\Traits\SelfLinkableTrait;
use Capco\AppBundle\Traits\SluggableTitleTrait;
use Capco\AppBundle\Traits\SocialNetworksValueTrait;
use Capco\AppBundle\Traits\SoftDeleteTrait;
use Capco\AppBundle\Traits\SummarizableTrait;
use Capco\AppBundle\Traits\TimestampableTrait;
use Capco\AppBundle\Traits\TrashableTrait;
use Capco\AppBundle\Traits\UuidTrait;
use Capco\AppBundle\Validator\Constraints as CapcoAssert;
use Capco\Capco\Facade\EntityInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Table(name="proposal", uniqueConstraints={
 *
 *    @ORM\UniqueConstraint(columns={ "proposal_form_id", "reference"}),
 * }, indexes={
 *
 *     @ORM\Index(name="idx_author", columns={"id", "author_id"}),
 *     @ORM\Index(name="idx_slug", columns={"id", "slug", "deleted_at"}),
 *     @ORM\Index(name="idx_proposalform_published", columns={"id", "is_draft", "trashed_at", "published", "proposal_form_id", "deleted_at"}),
 *     @ORM\Index(name="idx_proposal_published", columns={"id", "published", "deleted_at", "is_draft", "trashed_at"}),
 * })
 *
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\ProposalRepository")
 *
 * @ORM\HasLifecycleCallbacks()
 *
 * @CapcoAssert\HasResponsesToRequiredQuestions(message="proposal.missing_required_responses", formField="proposalForm")
 *
 * @CapcoAssert\HasDistrictIfMandatory()
 *
 * @CapcoAssert\HasThemeIfMandatory()
 *
 * @CapcoAssert\HasCategoryIfMandatory()
 *
 * @CapcoAssert\HasAddressIfMandatory()
 */
class Proposal implements EntityInterface, Publishable, Contribution, CommentableInterface, SelfLinkableInterface, SoftDeleteable, DisplayableInBOInterface, DraftableInterface, ReportableInterface, ContributionInterface, ExportableContributionInterface, \Stringable
{
    use AddressableTrait;
    use AuthorableTrait;
    use BodyUsingJoditWysiwygTrait;
    use CommentableWithoutCounterTrait;
    use CompletionStatusTrait;
    use DraftableTrait;
    use FollowableTrait;
    use HasResponsesTrait;
    use ModerableTrait;
    use NullableTextableTrait;
    use PublishableTrait;
    use ReferenceTrait;
    use SelfLinkableTrait;
    use SluggableTitleTrait;
    use SocialNetworksValueTrait;
    use SoftDeleteTrait;
    use SummarizableTrait;
    use TimestampableTrait;
    use TrashableTrait;
    use UuidTrait;

    public static $ratings = [1, 2, 3, 4, 5];

    /**
     * @Gedmo\Slug(fields={"title"}, updatable=false, unique=true)
     *
     * @ORM\Column(length=255, nullable=false, unique=true)
     */
    protected $slug;

    /**
     * @Gedmo\Timestampable(on="change", field={"title", "body"})
     *
     * @ORM\Column(name="updated_at", type="datetime", nullable=true)
     */
    protected $updatedAt;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\UserBundle\Entity\User", inversedBy="proposals")
     *
     * @ORM\JoinColumn(name="author_id", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    protected ?User $author = null;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\UserBundle\Entity\User")
     *
     * @ORM\JoinColumn(name="update_author_id", referencedColumnName="id", onDelete="CASCADE", nullable=true)
     */
    protected ?User $updateAuthor = null;

    /**
     * @Assert\NotNull()
     *
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\ProposalForm", inversedBy="proposals")
     *
     * @ORM\JoinColumn(name="proposal_form_id", referencedColumnName="id", onDelete="CASCADE", nullable=false)
     */
    protected ProposalForm $proposalForm;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\Reporting", mappedBy="proposal", cascade={"persist"}, orphanRemoval=true)
     */
    protected Collection $reports;

    /**
     * @ORM\ManyToMany(targetEntity="Capco\UserBundle\Entity\User", cascade={"persist"})
     *
     * @ORM\JoinTable(name="user_favorite_proposal")
     */
    protected Collection $likers;

    /**
     * @ORM\ManyToMany(targetEntity="Capco\AppBundle\Entity\Group", inversedBy="evaluating", cascade={"persist"})
     *
     * @ORM\JoinTable(name="user_evaluatin_proposal")
     */
    protected Collection $evaluers;

    /**
     * @ORM\Column(name="rating", type="integer", nullable=true)
     */
    private ?int $rating = null;

    /**
     * @ORM\Column(name="annotation", type="text", nullable=true)
     */
    private ?string $annotation = null;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\Theme", inversedBy="proposals", cascade={"persist"})
     *
     * @ORM\JoinColumn(name="theme_id", referencedColumnName="id", nullable=true, onDelete="SET NULL")
     */
    private ?Theme $theme = null;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\District\ProposalDistrict", inversedBy="proposals", cascade={"persist"})
     *
     * @ORM\JoinColumn(name="district_id", referencedColumnName="id", nullable=true, onDelete="SET NULL")
     */
    private ?ProposalDistrict $district = null;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\Status", cascade={"persist"}, inversedBy="proposals")
     *
     * @ORM\JoinColumn(name="status_id", referencedColumnName="id", nullable=true, onDelete="SET NULL")
     */
    private ?Status $status = null;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\ProposalCategory", cascade={"persist"}, inversedBy="proposals")
     *
     * @ORM\JoinColumn(name="category_id", referencedColumnName="id", nullable=true, onDelete="SET NULL")
     */
    private ?ProposalCategory $category = null;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProposalComment", mappedBy="proposal", cascade={"persist"})
     */
    private Collection $comments;

    /**
     * @ORM\OneToMany(
     *  targetEntity="Capco\AppBundle\Entity\Responses\AbstractResponse",
     *  mappedBy="proposal",
     *  cascade={"persist"}
     * )
     */
    private Collection $responses;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\Selection", mappedBy="proposal", cascade={"persist"}, orphanRemoval=true)
     */
    private Collection $selections;

    /**
     * @ORM\Column(name="estimation", type="float", nullable=true)
     */
    private ?float $estimation = null;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProgressStep", mappedBy="proposal", cascade={"persist","remove"},  orphanRemoval=true)
     */
    private Collection $progressSteps;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\Media", fetch="LAZY", cascade={"persist"})
     *
     * @ORM\JoinColumn(name="media_id", referencedColumnName="id", nullable=true, onDelete="SET NULL")
     *
     * @Assert\Valid()
     */
    private ?Media $media = null;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProposalSelectionVote", mappedBy="proposal", cascade={"persist"})
     */
    private Collection $selectionVotes;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProposalCollectVote", mappedBy="proposal", cascade={"persist"})
     */
    private Collection $collectVotes;

    /** TODO: To remove for a real dynamic evaluation */

    /**
     * @ORM\Column(name="service_pilote", type="text", nullable=true)
     */
    private ?string $servicePilote = null;

    /**
     * @ORM\Column(name="domaniality", type="text", nullable=true)
     */
    private ?string $domaniality = null;

    /**
     * @ORM\Column(name="compatibility", type="text", nullable=true)
     */
    private ?string $compatibility = null;

    /**
     * @ORM\Column(name="environmental_impact", type="text", nullable=true)
     */
    private ?string $environmentalImpact = null;

    /**
     * @ORM\Column(name="dimension", type="text", nullable=true)
     */
    private ?string $dimension = null;

    /**
     * @ORM\Column(name="functioning_impact", type="text", nullable=true)
     */
    private ?string $functioningImpact = null;

    /**
     * @ORM\Column(name="evaluation", type="text", nullable=true)
     */
    private ?string $evaluation = null;

    /**
     * @ORM\Column(name="delay", type="text", nullable=true)
     */
    private ?string $delay = null;

    /**
     * @ORM\Column(name="proposed_answer", type="text", nullable=true)
     */
    private ?string $proposedAnswer = null;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\ProposalEvaluation", mappedBy="proposal", cascade={"persist"}, orphanRemoval=true)
     */
    private ?ProposalEvaluation $proposalEvaluation = null;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\Follower", mappedBy="proposal", cascade={"persist"}, orphanRemoval=true)
     */
    private $followers;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\ProposalAssessment", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private ?ProposalAssessment $assessment;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\ProposalSupervisor", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private ?ProposalSupervisor $supervisor = null;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\ProposalDecision", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private ?ProposalDecision $decision;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\ProposalDecisionMaker", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private ?ProposalDecisionMaker $decisionMaker = null;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProposalAnalyst", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private Collection $proposalAnalysts;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProposalAnalysis", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private iterable $analyses;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProposalRevision", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private Collection $revisions;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\OfficialResponse", mappedBy="proposal", cascade={"persist", "remove"})
     */
    private ?OfficialResponse $officialResponse = null;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\ProposalSocialNetworks", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private ?ProposalSocialNetworks $proposalSocialNetworks = null;

    /**
     * @ORM\OneToMany(targetEntity=ProposalStepPaperVoteCounter::class, mappedBy="proposal", orphanRemoval=true)
     */
    private Collection $paperVotes;

    /**
     * @ORM\Column(name="is_archived", type="boolean", nullable=false)
     */
    private bool $isArchived = false;

    /**
     * @ORM\Column(name="requires_prior_moderation", type="boolean", options={"default" = false})
     */
    private bool $requiresPriorModeration = false;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\UserBundle\Entity\User")
     *
     * @ORM\JoinColumn(name="moderated_by_id", referencedColumnName="id", onDelete="SET NULL", nullable=true)
     */
    private ?User $moderatedBy = null;

    /**
     * @ORM\Column(name="moderated_at", type="datetime", nullable=true)
     */
    private ?\DateTime $moderatedAt = null;

    /**
     * @ORM\Column(name="email_token", type="text", length=255, nullable=true)
     */
    private ?string $emailToken = null;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\ProposalStatistics", mappedBy="proposal", cascade={"persist", "remove"}, orphanRemoval=true)
     */
    private ?ProposalStatistics $statistics = null;

    /**
     * @ORM\Column(name="consent_internal_communication_token", type="string", nullable=true)
     */
    private ?string $consentInternalCommunicationToken = null;

    /**
     * @ORM\ManyToOne(targetEntity=Participant::class, inversedBy="proposals")
     *
     * @ORM\JoinColumn(nullable=true)
     */
    private ?Participant $participant = null;

    public function __construct()
    {
        $this->selectionVotes = new ArrayCollection();
        $this->collectVotes = new ArrayCollection();
        $this->reports = new ArrayCollection();
        $this->comments = new ArrayCollection();
        $this->responses = new ArrayCollection();
        $this->updatedAt = null;
        $this->selections = new ArrayCollection();
        $this->likers = new ArrayCollection();
        $this->evaluers = new ArrayCollection();
        $this->followers = new ArrayCollection();
        $this->progressSteps = new ArrayCollection();
        $this->childConnections = new ArrayCollection();
        $this->parentConnections = new ArrayCollection();
        $this->proposalAnalysts = new ArrayCollection();
        $this->analyses = new ArrayCollection();
        $this->revisions = new ArrayCollection();
        $this->assessment = null;
        $this->decision = null;
        $this->paperVotes = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->getId() ? $this->getTitle() : 'New proposal';
    }

    public function getAuthor(): ?Author
    {
        return $this->author ?? $this->participant;
    }

    public function getKind(): string
    {
        return 'proposal';
    }

    public function getRelated()
    {
        return null;
    }

    public function hasBeenMerged(): bool
    {
        return \count(value: $this->getParentConnections()) > 0;
    }

    public function getSupervisor(): ?User
    {
        return $this->supervisor ? $this->supervisor->getSupervisor() : null;
    }

    public function setSupervisor(?ProposalSupervisor $proposalSupervisor): self
    {
        $this->supervisor = $proposalSupervisor;

        return $this;
    }

    public function changeSupervisor(User $supervisor, User $viewer): self
    {
        $this->supervisor->setSupervisor(supervisor: $supervisor)->setAssignedBy(assignedBy: $viewer);

        return $this;
    }

    public function removeSupervisor(): self
    {
        $this->supervisor = null;

        return $this;
    }

    public function getAssessment(): ?ProposalAssessment
    {
        return $this->assessment;
    }

    public function removeAssessment(): self
    {
        $this->assessment = null;

        return $this;
    }

    public function removeDecision(): self
    {
        $this->decision = null;

        return $this;
    }

    public function removeAnalysis(User $analyst): self
    {
        /** @var ProposalAnalysis $analysis */
        foreach ($this->analyses as $analysis) {
            if ($analysis->getUpdatedBy() === $analyst) {
                $this->analyses->removeElement($analysis);
            }
        }

        return $this;
    }

    public function getDecision(): ?ProposalDecision
    {
        return $this->decision;
    }

    public function setAssessment(?ProposalAssessment $assessment): self
    {
        $this->assessment = $assessment;

        return $this;
    }

    public function setDecision(?ProposalDecision $decision): self
    {
        $this->decision = $decision;

        return $this;
    }

    public function getDecisionMaker(): ?User
    {
        return $this->decisionMaker ? $this->decisionMaker->getDecisionMaker() : null;
    }

    public function removeDecisionMaker(): self
    {
        $this->decisionMaker = null;

        return $this;
    }

    /**
     * @return Collection|User[]
     */
    public function getAnalysts(): Collection
    {
        // TODO, wtf with this getter ? It just to get user list of analysts
        $analysts = new ArrayCollection();
        if (!$this->proposalAnalysts->isEmpty()) {
            /** @var ProposalAnalyst $proposalAnalyst */
            foreach ($this->proposalAnalysts as $proposalAnalyst) {
                $analysts->add(element: $proposalAnalyst->getAnalyst());
            }
        }

        return $analysts;
    }

    public function getAnalystsArray(): array
    {
        return $this->getAnalysts()->toArray();
    }

    public function removeAnalyst(User $analyst): self
    {
        if (!$this->proposalAnalysts->isEmpty()) {
            /** @var ProposalAnalyst $proposalAnalyst */
            foreach ($this->proposalAnalysts as $proposalAnalyst) {
                if ($analyst === $proposalAnalyst->getAnalyst()) {
                    $this->getProposalAnalysts()->removeElement(element: $proposalAnalyst);
                }
            }
        }

        return $this;
    }

    public function getProposalAnalysts(): Collection
    {
        return $this->proposalAnalysts;
    }

    public function getProposalAnalystsArray(): array
    {
        return $this->proposalAnalysts ? $this->proposalAnalysts->toArray() : [];
    }

    public function addAnalysts(array $analysts): self
    {
        foreach ($analysts as $analyst) {
            $this->addAnalyst(analyst: $analyst);
        }

        return $this;
    }

    public function addAnalyst(User $analyst): self
    {
        if (!$this->getAnalysts()->contains(element: $analyst)) {
            $this->addProposalAnalyst(proposalAnalyst: new ProposalAnalyst(proposal: $this, analyst: $analyst));
        }

        return $this;
    }

    public function addProposalAnalyst(ProposalAnalyst $proposalAnalyst): self
    {
        if (!$this->proposalAnalysts->contains(element: $proposalAnalyst)) {
            $proposalAnalyst->setProposal(proposal: $this);
            $this->proposalAnalysts[] = $proposalAnalyst;
        }

        return $this;
    }

    public function removeProposalAnalyst(ProposalAnalyst $proposalAnalyst): self
    {
        if ($this->proposalAnalysts->contains(element: $proposalAnalyst)) {
            $this->proposalAnalysts->removeElement(element: $proposalAnalyst);
        }

        return $this;
    }

    public function clearProposalAnalysts(): self
    {
        $this->proposalAnalysts->clear();

        return $this;
    }

    public function clearProposalAnalyses(): self
    {
        $this->analyses->clear();

        return $this;
    }

    public function getAnalyses(): iterable
    {
        return $this->analyses;
    }

    public function getAnalysesArray(): array
    {
        return $this->analyses ? $this->analyses->toArray() : [];
    }

    public function addAnalysis(ProposalAnalysis $proposalAnalysis): self
    {
        if (!$this->analyses->contains($proposalAnalysis)) {
            $this->analyses[] = $proposalAnalysis;
            $proposalAnalysis->setProposal(proposal: $this);
        }

        return $this;
    }

    public function setAnalyses(iterable $analyses): self
    {
        $this->analyses = $analyses;

        return $this;
    }

    public function removeProposalAnalysis(ProposalAnalysis $proposalAnalysis): self
    {
        if ($this->analyses->contains($proposalAnalysis)) {
            $this->analyses->removeElement($proposalAnalysis);
        }

        return $this;
    }

    public function setProposalDecisionMaker(
        ?ProposalDecisionMaker $proposalDecisionMaker = null
    ): self {
        $this->decisionMaker = $proposalDecisionMaker;

        return $this;
    }

    public function getProposalDecisionMaker(): ?ProposalDecisionMaker
    {
        return $this->decisionMaker;
    }

    public function changeDecisionMaker(User $decisionMaker): self
    {
        if ($this->decisionMaker) {
            $this->decisionMaker->setDecisionMaker(decisionMaker: $decisionMaker);
        }

        return $this;
    }

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(?int $rating = null): self
    {
        $this->rating = $rating;

        return $this;
    }

    public function getAnnotation(): ?string
    {
        return $this->annotation;
    }

    public function setAnnotation(?string $annotation = null): self
    {
        $this->annotation = $annotation;

        return $this;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(?Status $status = null): self
    {
        $this->status = $status;

        return $this;
    }

    public function getCategory(): ?ProposalCategory
    {
        return $this->category;
    }

    public function setCategory(?ProposalCategory $category = null): self
    {
        $this->category = $category;

        return $this;
    }

    public function getTheme(): ?Theme
    {
        return $this->theme;
    }

    public function setTheme(?Theme $theme = null): self
    {
        $this->theme = $theme;
        if ($theme) {
            $theme->addProposal(proposal: $this);
        }

        return $this;
    }

    public function getDistrict()
    {
        return $this->district;
    }

    public function setDistrict(?ProposalDistrict $district = null, bool $add = true): self
    {
        $this->district = $district;
        if ($district && $add) {
            $district->addProposal(proposal: $this);
        }

        return $this;
    }

    public function getUpdateAuthor(): ?User
    {
        return $this->updateAuthor;
    }

    public function setUpdateAuthor(?User $updateAuthor = null): self
    {
        $this->updateAuthor = $updateAuthor;

        return $this;
    }

    public function getForm(): ProposalForm
    {
        return $this->proposalForm;
    }

    public function getProposalForm(): ProposalForm
    {
        return $this->proposalForm;
    }

    public function setProposalForm(ProposalForm $proposalForm): self
    {
        $this->proposalForm = $proposalForm;

        return $this;
    }

    public function getStep(): ?CollectStep
    {
        return $this->proposalForm ? $this->proposalForm->getStep() : null;
    }

    public function requiresPriorModeration(): bool
    {
        return $this->requiresPriorModeration;
    }

    public function getRequiresPriorModeration(): bool
    {
        return $this->requiresPriorModeration();
    }

    public function setRequiresPriorModeration(bool $requiresPriorModeration): self
    {
        $this->requiresPriorModeration = $requiresPriorModeration;

        return $this;
    }

    public function isAwaitingEmailConfirmationForPriorModeration(): bool
    {
        $author = $this->getAuthor();

        return $this->requiresPriorModeration && (
            ($author instanceof ContributorInterface && !$author->isEmailConfirmed())
            || ($this->participant instanceof Participant && ContributionCompletionStatus::MISSING_REQUIREMENTS === $this->completionStatus)
        );
    }

    public function isPendingPriorModerationDecision(): bool
    {
        return $this->requiresPriorModeration
            && !$this->isAwaitingEmailConfirmationForPriorModeration()
            && ProposalPublicationStatus::MODERATED === $this->getPublicationStatus()
            && null === $this->moderatedAt;
    }

    public function canViewPendingModerationWithEmailToken(?string $token): bool
    {
        return null !== $this->participant
            && !$this->isArchived()
            && $this->isPendingPriorModerationDecision()
            && null !== $this->emailToken
            && '' !== $this->emailToken
            && null !== $token
            && '' !== $token
            && hash_equals(known_string: $this->emailToken, user_string: $token);
    }

    public function isWaitingForPriorModeration(): bool
    {
        return $this->isAwaitingEmailConfirmationForPriorModeration() || $this->isPendingPriorModerationDecision();
    }

    public function getModeratedBy(): ?User
    {
        return $this->moderatedBy;
    }

    public function setModeratedBy(?User $moderatedBy): self
    {
        $this->moderatedBy = $moderatedBy;

        return $this;
    }

    public function getModeratedAt(): ?\DateTime
    {
        return $this->moderatedAt;
    }

    public function setModeratedAt(?\DateTime $moderatedAt): self
    {
        $this->moderatedAt = $moderatedAt;

        return $this;
    }

    public function getResponsesQuestions(): Collection
    {
        return $this->proposalForm->getRealQuestions();
    }

    public function setResponseOn(AbstractResponse $response): self
    {
        $response->setProposal(proposal: $this);

        return $this;
    }

    public function getReports(): iterable
    {
        return $this->reports;
    }

    public function addReport(Reporting $report): self
    {
        if (!$this->reports->contains(element: $report)) {
            $this->reports->add($report);
        }

        return $this;
    }

    public function removeReport(Reporting $report): self
    {
        $this->reports->removeElement(element: $report);

        return $this;
    }

    public function addSelection(Selection $selection): self
    {
        if (!$this->selections->contains(element: $selection)) {
            $this->selections[] = $selection;
            $selection->setProposal(proposal: $this);
        }

        return $this;
    }

    public function removeSelection(Selection $selection): self
    {
        $this->selections->removeElement(element: $selection);

        return $this;
    }

    public function getSelections(): Collection
    {
        return $this->selections;
    }

    public function getSelectionsArray(): iterable
    {
        return $this->selections->toArray();
    }

    public function getClassName(): string
    {
        return 'Proposal';
    }

    /**
     * @deprecated: please consider using `viewerCanSee` instead.
     *
     * @param null|mixed $user
     */
    public function canDisplay($user = null): bool
    {
        if ($this->isPublished()) {
            return $this->getStep() ? $this->getStep()->canDisplay(user: $user) : false;
        }

        return $this->getAuthor() === $user;
    }

    public function viewerIsAdminOrOwner(?User $viewer): bool
    {
        return $viewer && ($viewer->isAdmin() || $this->getProjectOwner() === $viewer);
    }

    public function viewerIsOfSameOrganization(?User $viewer): bool
    {
        $author = $this->getAuthor();

        if (!$author instanceof User || null === $author->getOrganizationId()) {
            return false;
        }

        return $viewer && $author->getOrganizationId() === $viewer->getOrganizationId();
    }

    public function viewerCanSeeInBo($user = null): bool
    {
        return $this->viewerIsAdminOrOwner(viewer: $user) || $this->viewerIsOfSameOrganization(viewer: $user);
    }

    public function viewerCanUpdate(?User $viewer = null): bool
    {
        return $viewer && ($this->getAuthor() === $viewer || $this->viewerIsAdminOrOwner(viewer: $viewer));
    }

    public function viewerCanSee(?User $viewer = null): bool
    {
        if ($this->viewerIsAdminOrOwner(viewer: $viewer)) {
            return true;
        }

        if ($viewer) {
            $projectOwner = $this->getProjectOwner();
            if ($projectOwner instanceof Organization && $viewer->isMemberOfOrganization(organization: $projectOwner)) {
                return true;
            }
        }

        $isPrivate = $this->isPrivate();
        $isPublishedPrivateProposal = $isPrivate && !$this->isDraft() && !$this->isDeleted() && $this->isPublished();
        if ($isPublishedPrivateProposal && $this->viewerIsOfSameOrganization(viewer: $viewer)
            && $this->getStep()?->canDisplay(user: $viewer)
        ) {
            return true;
        }

        $hasRestrictedPrivateAudience = $isPrivate && (!$this->isSelected() || ($this->isDraft() && !$this->isDeleted()));
        if ($viewer && ($hasRestrictedPrivateAudience || $isPublishedPrivateProposal)
            && $this->viewerHasAnalysisAssignment(viewer: $viewer)
        ) {
            return true;
        }

        if ($hasRestrictedPrivateAudience && (null === $viewer || $this->getAuthor() !== $viewer)) {
            return false;
        }

        if ($this->isDraft()) {
            return !$this->isDeleted() && null !== $viewer && $this->getAuthor() === $viewer;
        }

        // A first visible refusal has never been published but must remain accessible
        // on public steps so that visitors can see the refusal and its reason.
        if (
            $this->requiresPriorModeration()
            && null !== $this->getModeratedAt()
            && Trashable::STATUS_VISIBLE === $this->getTrashedStatus()
            && !$this->isDeleted()
            && !$this->isArchived()
            && !$isPrivate
            && $this->getStep()?->canDisplay(user: $viewer)
        ) {
            return true;
        }

        if ($this->isPublished()) {
            if (!$this->isDeleted()) {
                return $this->getStep() ? $this->getStep()->canDisplay(user: $viewer) : false;
            }

            return false;
        }

        return null !== $viewer && $this->getAuthor() === $viewer;
    }

    public function isPrivate(): bool
    {
        return $this->getProposalForm() && $this->getProposalForm()->getStep()
            ? $this->getProposalForm()
                ->getStep()
                ->isPrivate()
            : false;
    }

    public function isSelected(): bool
    {
        return !$this->getSelections()->isEmpty();
    }

    public function isVisible(): bool
    {
        return !$this->isPrivate() || $this->isSelected();
    }

    public function isInRevision(): bool
    {
        $revisions = $this->getRevisions()->filter(
            p: fn (ProposalRevision $revision) => ProposalRevisionStateType::PENDING
                === $revision->getState()
        );

        return $revisions->count() > 0;
    }

    public function canContribute($viewer = null): bool
    {
        $canContribute
            = ($this->isPublished() || $this->isDraft())
            && !$this->isTrashed()
            && $this->getStep()
            && $this->getStep()->canContribute(user: $viewer);

        return $canContribute || ($viewer === $this->getAuthor() && $this->isInRevision());
    }

    public function acceptNewComments(): bool
    {
        return $this->isPublished()
            && !$this->isTrashed()
            && $this->proposalForm
            && $this->proposalForm->isCommentable()
            && $this->isCommentable();
    }

    public function getEstimation(): ?float
    {
        return $this->estimation;
    }

    public function setEstimation(?float $estimation = null): self
    {
        $this->estimation = $estimation;

        return $this;
    }

    public function getLikers(): iterable
    {
        return $this->likers;
    }

    public function addLiker(User $liker): self
    {
        if (!$this->likers->contains(element: $liker)) {
            $this->likers[] = $liker;
        }

        return $this;
    }

    public function removeLiker(User $liker): self
    {
        $this->likers->removeElement(element: $liker);

        return $this;
    }

    public function getSelectionSteps(): array
    {
        $steps = [];

        /** @var Selection $selection */
        foreach ($this->selections as $selection) {
            $steps[] = $selection->getSelectionStep();
        }

        return $steps;
    }

    public function getProject(): ?Project
    {
        if (
            $this->getProposalForm()
            && $this->getProposalForm()->getStep()
            && $this->getProposalForm()
                ->getStep()
                ->getProject()
        ) {
            return $this->getProposalForm()
                ->getStep()
                ->getProject()
            ;
        }

        return null;
    }

    public function getProjectId(): ?string
    {
        if (
            $this->getProposalForm()
            && $this->getProposalForm()->getStep()
            && $this->getProposalForm()
                ->getStep()
                ->getProject()
        ) {
            return $this->getProposalForm()
                ->getStep()
                ->getProjectId()
            ;
        }

        return null;
    }

    public function getProjectOwner(): ?Owner
    {
        return $this->getProject() ? $this->getProject()->getOwner() : null;
    }

    public function getSelectionStepsIds(): array
    {
        $mappedValues = [];

        foreach ($this->getSelections()->getValues() as $key => $value2) {
            $mappedValues[$key] = $value2->getSelectionStep() ? $value2->getSelectionStep()->getId() : null;
        }

        return array_filter(
            array: $mappedValues,
            callback: fn ($value) => null !== $value
        );
    }

    public function getProgressSteps(): Collection
    {
        return $this->progressSteps;
    }

    public function setProgressSteps(Collection $progressSteps): self
    {
        $this->progressSteps = $progressSteps;

        return $this;
    }

    public function getSelectionVotes(): Collection
    {
        return $this->selectionVotes;
    }

    public function setSelectionVotes(Collection $votes): self
    {
        $this->selectionVotes = $votes;

        return $this;
    }

    public function getCollectVotes(): Collection
    {
        return $this->collectVotes;
    }

    public function getCollectAnonymousVotes(): Collection
    {
        return $this->collectVotes->filter(p: fn ($vote) => null !== $vote->getParticipant());
    }

    public function getSelectionAnonymousVotes(): Collection
    {
        return $this->selectionVotes->filter(p: fn ($vote) => null !== $vote->getParticipant());
    }

    public function addSelectionVote(ProposalSelectionVote $selectionVote): self
    {
        if (!$this->selectionVotes->contains(element: $selectionVote)) {
            $this->selectionVotes->add($selectionVote);
        }

        return $this;
    }

    public function removeSelectionVote(ProposalSelectionVote $vote): self
    {
        if ($this->selectionVotes->contains(element: $vote)) {
            $this->selectionVotes->removeElement(element: $vote);
        }

        return $this;
    }

    public function addCollectVote(ProposalCollectVote $vote): self
    {
        if (!$this->collectVotes->contains(element: $vote)) {
            $this->collectVotes->add($vote);
        }

        return $this;
    }

    public function addProgressStep(ProgressStep $progressStep): self
    {
        if (!$this->progressSteps->contains(element: $progressStep)) {
            $this->progressSteps->add($progressStep);
            $progressStep->setProposal(proposal: $this);
        }

        return $this;
    }

    public function removeCollectVote(ProposalCollectVote $vote): self
    {
        if ($this->collectVotes->contains(element: $vote)) {
            $this->collectVotes->removeElement(element: $vote);
        }

        return $this;
    }

    public function removeProgressStep(ProgressStep $progressStep): self
    {
        if ($this->progressSteps->contains(element: $progressStep)) {
            $this->progressSteps->removeElement(element: $progressStep);
        }

        return $this;
    }

    public function canHaveProgessSteps(): bool
    {
        if (!$this->getProposalForm()) {
            // for sonata
            return false;
        }

        return $this->getProposalForm()
            && $this->getProposalForm()->getStep()
            && $this->getProposalForm()
                ->getStep()
                ->getProject()
            && $this->getProposalForm()
                ->getStep()
                ->getProject()
                ->getSteps()
                ->exists(p: fn ($key, $step) => $step->getStep()->isSelectionStep()
                    && $step->getStep()->isAllowingProgressSteps())
        ;
    }

    public function getMedia(): ?Media
    {
        return $this->media;
    }

    public function setMedia(?Media $media = null): self
    {
        $this->media = $media;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getServicePilote(): ?string
    {
        return $this->servicePilote;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setServicePilote(?string $servicePilote = null): self
    {
        $this->servicePilote = $servicePilote;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getDomaniality(): ?string
    {
        return $this->domaniality;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setDomaniality(string $domaniality): self
    {
        $this->domaniality = $domaniality;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getCompatibility(): ?string
    {
        return $this->compatibility;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setCompatibility(?string $compatibility = null): self
    {
        $this->compatibility = $compatibility;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getEnvironmentalImpact(): ?string
    {
        return $this->environmentalImpact;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setEnvironmentalImpact(?string $environmentalImpact = null): self
    {
        $this->environmentalImpact = $environmentalImpact;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getDimension(): ?string
    {
        return $this->dimension;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setDimension(?string $dimension = null): self
    {
        $this->dimension = $dimension;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getFunctioningImpact(): ?string
    {
        return $this->functioningImpact;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setFunctioningImpact(?string $functioningImpact = null): self
    {
        $this->functioningImpact = $functioningImpact;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getEvaluation(): ?string
    {
        return $this->evaluation;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setEvaluation(?string $evaluation = null): self
    {
        $this->evaluation = $evaluation;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getDelay(): ?string
    {
        return $this->delay;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setDelay(?string $delay = null): self
    {
        $this->delay = $delay;

        return $this;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function getProposedAnswer(): ?string
    {
        return $this->proposedAnswer;
    }

    /**
     * @deprecated This was added for fabriquecitoyenne.rennes.fr when we didn't had an evaluation tool.
     */
    public function setProposedAnswer(?string $proposedAnswer = null): self
    {
        $this->proposedAnswer = $proposedAnswer;

        return $this;
    }

    public function getFullReference(): string
    {
        return $this->getProposalForm()->getReference() . '-' . $this->getReference();
    }

    /**
     * Useful for the proposal status change notifier and the GraphQL `lastStatus` field.
     */
    public function lastStatus()
    {
        /** @var Selection[] $projectSteps */
        $selections = $this->getSelections()->toArray();

        usort(array: $selections, callback: fn ($step, $nextStep) => $nextStep->getStep()->getPosition() <=> $step->getStep()->getPosition());

        $findStatus = null;
        $loop = 0;

        while (null === $findStatus && $loop < \count(value: $selections)) {
            /** @var Selection $selection */
            $selection = $selections[$loop];

            if (null !== $selection->getStatus()) {
                $findStatus = $selection->getStatus();
            }

            ++$loop;
        }

        if (null !== $findStatus) {
            return $findStatus;
        }

        return $this->getStatus();
    }

    /**
     * @deprecated this is our legacy evaluation tool
     */
    public function getProposalEvaluation(): ?ProposalEvaluation
    {
        return $this->proposalEvaluation;
    }

    /**
     * @deprecated this is our legacy evaluation tool
     */
    public function setProposalEvaluation(ProposalEvaluation $proposalEvaluation): self
    {
        $this->proposalEvaluation = $proposalEvaluation;

        return $this;
    }

    /**
     * @deprecated this is our legacy evaluation tool
     */
    public function getEvaluers(): Collection
    {
        return $this->evaluers;
    }

    /**
     * @deprecated this is our legacy evaluation tool
     */
    public function setEvaluers(Collection $evaluers): self
    {
        $this->evaluers = $evaluers;

        return $this;
    }

    /**
     * @deprecated this is our legacy evaluation tool
     */
    public function addEvaluer(Group $group): self
    {
        if (!$this->evaluers->contains(element: $group)) {
            $this->evaluers->add($group);
        }

        return $this;
    }

    /**
     * @deprecated this is our legacy evaluation tool
     */
    public function removeEvaluer(Group $group): self
    {
        $this->evaluers->removeElement(element: $group);

        return $this;
    }

    public function getGlobalProgressStatus(): string
    {
        if ($decision = $this->getDecision()) {
            if (ProposalStatementState::DONE === $decision->getState()) {
                return $decision->isApproved()
                    ? ProposalStatementState::FAVOURABLE
                    : ProposalStatementState::UNFAVOURABLE;
            }

            return $decision->getState();
        }

        if ($this->getAssessment()) {
            return ProposalStatementState::IN_PROGRESS;
        }

        if (($analyses = $this->getAnalyses()) && !empty($analyses)) {
            foreach ($analyses as $analysis) {
                if (ProposalStatementState::TODO !== $analysis->getState()) {
                    return ProposalStatementState::IN_PROGRESS;
                }
            }
        }

        return ProposalStatementState::TODO;
    }

    public function isIndexable(): bool
    {
        return !$this->isDeleted() && $this->getStep() && !$this->isAwaitingEmailConfirmationForPriorModeration();
    }

    public static function getElasticsearchPriority(): int
    {
        return 14;
    }

    public static function getElasticsearchTypeName(): string
    {
        return 'proposal';
    }

    /**
     * @return list<string>
     */
    public static function getElasticsearchSerializationGroups(): array
    {
        return [
            'ElasticsearchProposalNestedStep',
            'ElasticsearchProposalNestedAuthor',
            'ElasticsearchProposalNestedProject',
            'ElasticsearchProposalNestedTheme',
            'ElasticsearchProposalNestedDistrict',
            'ElasticsearchProposalNestedProposalStatistics',
            'ElasticsearchProposalStatistics',
            'ElasticsearchProposal',
        ];
    }

    public function getRevisions(): Collection
    {
        return $this->revisions;
    }

    public function getRevisionsArray(): array
    {
        return $this->revisions ? $this->revisions->toArray() : [];
    }

    public function addRevision(ProposalRevision $revision): self
    {
        if (!$this->revisions->contains(element: $revision)) {
            $this->revisions->add($revision);
            $revision->setProposal(proposal: $this);
        }

        return $this;
    }

    public function removeRevision(ProposalRevision $revision): self
    {
        if ($this->revisions->contains(element: $revision)) {
            $this->revisions->removeElement(element: $revision);
            if ($revision->getProposal() === $this) {
                $revision->setProposal(proposal: null);
            }
        }

        return $this;
    }

    public function getOfficialResponse(): ?OfficialResponse
    {
        return $this->officialResponse;
    }

    public function setOfficialResponse(OfficialResponse $officialResponse): self
    {
        $this->officialResponse = $officialResponse;

        // set the owning side of the relation if necessary
        if ($officialResponse->getProposal() !== $this) {
            $officialResponse->setProposal(proposal: $this);
        }

        return $this;
    }

    public function getStatistics(): ?ProposalStatistics
    {
        return $this->statistics;
    }

    public function setStatistics(ProposalStatistics $statistics): self
    {
        $this->statistics = $statistics;

        // set the owning side of the relation if necessary
        if ($statistics->getProposal() !== $this) {
            $statistics->setProposal(proposal: $this);
        }

        return $this;
    }

    public function isProposalAuthorAllowedToAddNews(): bool
    {
        $steps = $this->getProject() ? $this->getProject()->getSteps() : [];
        $selectionSteps = new ArrayCollection(elements: $this->getSelectionSteps());
        if (empty($steps)) {
            return false;
        }
        // @var ProjectAbstractStep $step
        foreach ($steps as $pas) {
            $step = $pas->getStep();

            if (
                $step instanceof CollectStep
                && $step->isAllowAuthorsToAddNews()
                && $step->isOpen()
            ) {
                return true;
            }
            if (
                $step instanceof SelectionStep
                && $selectionSteps->contains(element: $step)
                && $step->isAllowAuthorsToAddNews()
                && $step->isOpen()
            ) {
                return true;
            }
        }

        return false;
    }

    public function getProposalSocialNetworks(): ?ProposalSocialNetworks
    {
        return $this->proposalSocialNetworks;
    }

    public function setProposalSocialNetworks(?ProposalSocialNetworks $proposalSocialNetworks): self
    {
        $this->proposalSocialNetworks = $proposalSocialNetworks;

        return $this;
    }

    public function getPaperVotes(): Collection
    {
        return $this->paperVotes;
    }

    public function addPaperVote(ProposalStepPaperVoteCounter $paperVote): self
    {
        if (!$this->paperVotes->contains(element: $paperVote)) {
            $this->paperVotes->add($paperVote);

            // set the owning side of the relation if necessary
            $paperVote->setProposal(proposal: $this);
        }

        return $this;
    }

    public function removePaperVote(ProposalStepPaperVoteCounter $paperVote): self
    {
        if ($this->paperVotes->removeElement(element: $paperVote)) {
            // set the owning side to null (unless already changed)
            if ($paperVote->getProposal() === $this) {
                $paperVote->setProposal(proposal: null);
            }
        }

        return $this;
    }

    public function getType(): ?string
    {
        return $this->getForm()
            ? $this->getForm()->getObjectType()
            : ProposalFormObjectType::PROPOSAL;
    }

    public function getPublicationStatus(): string
    {
        if ($this->isDeleted()) {
            return ProposalPublicationStatus::DELETED;
        }

        if ($this->isDraft()) {
            return ProposalPublicationStatus::DRAFT;
        }

        if ($this->isTrashed()) {
            if (Trashable::STATUS_VISIBLE === $this->getTrashedStatus()) {
                return ProposalPublicationStatus::TRASHED;
            }

            return ProposalPublicationStatus::TRASHED_NOT_VISIBLE;
        }

        if (!$this->isPublished()) {
            if ($this->requiresPriorModeration() && !$this->isAwaitingEmailConfirmationForPriorModeration()) {
                return ProposalPublicationStatus::MODERATED;
            }

            return ProposalPublicationStatus::UNPUBLISHED;
        }

        return ProposalPublicationStatus::PUBLISHED;
    }

    public function isArchived(): bool
    {
        return $this->isArchived;
    }

    public function setIsArchived(bool $isArchived): self
    {
        if ($isArchived) {
            $this->setDraft(draft: false);
            $this->setDeletedAt(deletedAt: null);
            $this->setTrashedStatus(status: null);
            $this->setTrashedReason(trashedReason: null);
            $this->setTrashedAt();
        }

        $this->isArchived = $isArchived;

        return $this;
    }

    public function getArchivableStepConfig(CollectStep|SelectionStep|null $step = null): ?array
    {
        if ((null === $step || $step === $this->getStep()) && $this->getStep()->getProposalArchivedTime() > 0) {
            return [
                'step' => $this->getStep(),
                'startDate' => $this->publishedAt,
            ];
        }

        /** * @var Selection $selection  */
        foreach ($this->selections as $selection) {
            if ((null === $step || $step === $selection->getStep()) && $selection->getStep()->getProposalArchivedTime() > 0) {
                return [
                    'step' => $selection->getSelectionStep(),
                    'startDate' => $selection->getCreatedAt(),
                ];
            }
        }

        return null;
    }

    public function getConsentInternalCommunicationToken(): ?string
    {
        return $this->consentInternalCommunicationToken;
    }

    public function setConsentInternalCommunicationToken(?string $consentInternalCommunicationToken): self
    {
        $this->consentInternalCommunicationToken = $consentInternalCommunicationToken;

        return $this;
    }

    public function getLastStepContainingProposal(): AbstractStep
    {
        $selections = $this->getSelections();

        if ($selections->isEmpty()) {
            return $this->getStep();
        }

        return $selections->last()->getSelectionStep();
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

    public function getEmailToken(): ?string
    {
        return $this->emailToken;
    }

    public function setEmailToken(?string $emailToken): self
    {
        $this->emailToken = $emailToken;

        return $this;
    }

    public function getContributor(): ?ContributorInterface
    {
        return $this->author ?? $this->participant;
    }

    public function setContributor(ContributorInterface $contributor): self
    {
        if ($contributor instanceof User) {
            $this->setParticipant(participant: null);
            $this->setAuthor(author: $contributor);

            return $this;
        }
        if ($contributor instanceof Participant) {
            $this->setParticipant(participant: $contributor);
            $this->setAuthor(author: null);

            return $this;
        }

        return $this;
    }

    private function viewerHasAnalysisAssignment(User $viewer): bool
    {
        $decisionMaker = $this->getDecisionMaker();
        $supervisor = $this->getSupervisor();
        $viewerId = $viewer->getId();

        return $this->getAnalysts()->contains(element: $viewer)
            || $viewer === $decisionMaker
            || $viewer === $supervisor
            || (null !== $viewerId && ($viewerId === $decisionMaker?->getId() || $viewerId === $supervisor?->getId()));
    }
}
