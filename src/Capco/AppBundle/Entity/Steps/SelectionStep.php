<?php

namespace Capco\AppBundle\Entity\Steps;

use Capco\AppBundle\Entity\Interfaces\DefaultStatusInterface;
use Capco\AppBundle\Entity\Interfaces\ParticipativeStepInterface;
use Capco\AppBundle\Entity\Interfaces\VotableStepInterface;
use Capco\AppBundle\Entity\MediatorParticipantStep;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Selection;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Enum\ActionButtonLabel;
use Capco\AppBundle\Enum\ProposalSort;
use Capco\AppBundle\Enum\SelectionStepSubTypes;
use Capco\AppBundle\Enum\VoteButtonIcon;
use Capco\AppBundle\Traits\AllowAuthorsToAddNewsTrait;
use Capco\AppBundle\Traits\ProposalArchivedTrait;
use Capco\AppBundle\Traits\SecretBallotTrait;
use Capco\AppBundle\Traits\TimelessStepTrait;
use Capco\AppBundle\Traits\VoteThresholdTrait;
use Capco\AppBundle\Traits\VoteTypeTrait;
use Capco\AppBundle\Validator\Constraints as CapcoAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\SelectionStepRepository")
 *
 * @CapcoAssert\VoteMin
 */
class SelectionStep extends AbstractStep implements ParticipativeStepInterface, VotableStepInterface, DefaultStatusInterface, ProposalStepInterface
{
    use AllowAuthorsToAddNewsTrait;
    use ProposalArchivedTrait;
    use SecretBallotTrait;
    use TimelessStepTrait;
    use VoteThresholdTrait;
    use VoteTypeTrait;

    final public const TYPE = 'selection';
    final public const VOTE_TYPE_DISABLED = 0;
    final public const VOTE_TYPE_SIMPLE = 1;
    final public const VOTE_TYPE_BUDGET = 2;

    /**
     * @var array|int[]
     */
    public static array $voteTypeLabels = [
        'step.selection.vote_type.disabled' => self::VOTE_TYPE_DISABLED,
        'step.selection.vote_type.simple' => self::VOTE_TYPE_SIMPLE,
        'step.selection.vote_type.budget' => self::VOTE_TYPE_BUDGET,
    ];

    /**
     * @var array|string[]
     */
    public static array $sort = [
        'old',
        'last',
        'votes',
        'least-votes',
        'comments',
        'random',
        'expensive',
        'cheap',
    ];

    /**
     * @var array|string[]
     */
    public static array $sortLabels = [
        'global.filter_f_comments' => 'comments',
        'global.filter_f_last' => 'last',
        'global.filter_f_old' => 'old',
        'global.random' => 'random',
        'step.sort.votes' => 'votes',
        'step.sort.least-votes' => 'least-votes',
        'step.sort.expensive' => 'expensive',
        'step.sort.cheap' => 'cheap',
    ];

    /**
     * @var Collection<int, Selection>
     *
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\Selection", mappedBy="selectionStep", cascade={"persist"}, orphanRemoval=true)
     */
    private Collection $selections;

    /**
     * @ORM\Column(name="allowing_progess_steps", type="boolean", options={"default": false})
     */
    private bool $allowingProgressSteps = false;

    /**
     * @ORM\Column(name="default_sort", type="string", nullable=false)
     *
     * @Assert\Choice(choices={"old","last","votes","least-votes","comments","random", "cheap", "expensive"})
     */
    private string $defaultSort = ProposalSort::RANDOM;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\Status")
     *
     * @ORM\JoinColumn(name="default_status_id", nullable=true, onDelete="SET NULL")
     */
    private ?Status $defaultStatus = null;

    /**
     * @ORM\OneToMany(targetEntity=MediatorParticipantStep::class, mappedBy="step", orphanRemoval=true)
     */
    private Collection $mediatorParticipantSteps;

    /**
     * @ORM\Column(name="sub_type", type="string", nullable=false)
     */
    private string $subType = SelectionStepSubTypes::VOTE;

    /**
     * @var Collection<int, ProposalSelectionVote>
     *
     * @ORM\OneToMany(targetEntity=ProposalSelectionVote::class, mappedBy="selectionStep")
     */
    private Collection $selectionVotes;

    /**
     * @ORM\Column(name="vote_button_icon", type="string", nullable=false, options={"default": "thumb_up"})
     */
    private string $voteButtonIcon = VoteButtonIcon::THUMB_UP;

    /**
     * @ORM\Column(name="action_button_label", type="string", nullable=false, options={"default": "vote"})
     */
    private ?string $actionButtonLabel = ActionButtonLabel::VOTE;

    public function __construct()
    {
        parent::__construct();
        $this->selections = new ArrayCollection();
        $this->mediatorParticipantSteps = new ArrayCollection();
    }

    public function addSelection(Selection $selection): self
    {
        if (!$this->selections->contains(element: $selection)) {
            $this->selections[] = $selection;
            $selection->setSelectionStep(selectionStep: $this);
        }

        return $this;
    }

    public function removeSelection(Selection $selection)
    {
        $this->selections->removeElement(element: $selection);
    }

    public function getSelections()
    {
        return $this->selections;
    }

    public function getDefaultSort(): string
    {
        return $this->defaultSort;
    }

    /**
     * @return $this
     */
    public function setDefaultSort(mixed $defaultSort): self
    {
        $this->defaultSort = $defaultSort;

        return $this;
    }

    public function getDefaultStatus(): ?Status
    {
        return $this->defaultStatus;
    }

    public function setDefaultStatus(?Status $defaultStatus = null): self
    {
        $this->defaultStatus = $defaultStatus;

        return $this;
    }

    public function isAllowingProgressSteps(): bool
    {
        return $this->allowingProgressSteps;
    }

    public function setAllowingProgressSteps(bool $allowingProgressSteps): self
    {
        $this->allowingProgressSteps = $allowingProgressSteps;

        return $this;
    }

    public function getType(): string
    {
        return self::TYPE;
    }

    public function isSelectionStep(): bool
    {
        return true;
    }

    public function getProposalForm(): ProposalForm
    {
        if ($this->getProject()) {
            /** @var ProjectAbstractStep $step */
            $step = (new ArrayCollection(elements: $this->getProject()->getExportableSteps()))
                ->filter(p: fn (ProjectAbstractStep $step) => $step->getStep()->isCollectStep())
                ->first()
            ;

            if ($step && $step->getStep() && $step->getStep()->getProposalForm()) {
                return $step->getStep()->getProposalForm();
            }
        }

        throw new \RuntimeException(message: $this->getId() . ' : no proposalForm found for this selection step');
    }

    public function getProposalFormId(): string
    {
        return $this->getProposalForm()->getId();
    }

    /**
     * @return array<Proposal>
     */
    public function getProposals(): array
    {
        $proposals = [];
        foreach ($this->selections as $selection) {
            $proposals[] = $selection->getProposal();
        }

        return $proposals;
    }

    public function canShowProposals(): bool
    {
        return $this->getStartAt() <= new \DateTime();
    }

    public function isParticipative(): bool
    {
        return true;
    }

    public function useAddressOrMap(): bool
    {
        if ($this->getProposalForm() && $this->getProposalForm()->isMapViewEnabled()) {
            return true;
        }
        if ($this->getProposalForm() && $this->getProposalForm()->getUsingAddress()) {
            return true;
        }
        foreach ($this->getRequirements() as $requirement) {
            if ('POSTAL_ADDRESS' === $requirement->getType()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Collection<int, MediatorParticipantStep>
     */
    public function getMediatorParticipantSteps(): Collection
    {
        return $this->mediatorParticipantSteps;
    }

    public function addMediatorParticipantStep(MediatorParticipantStep $mediatorParticipantStep): self
    {
        if (!$this->mediatorParticipantSteps->contains(element: $mediatorParticipantStep)) {
            $this->mediatorParticipantSteps[] = $mediatorParticipantStep;
            $mediatorParticipantStep->setStep(step: $this);
        }

        return $this;
    }

    public function removeMediatorParticipantStep(MediatorParticipantStep $mediatorParticipantStep): self
    {
        if ($this->mediatorParticipantSteps->removeElement(element: $mediatorParticipantStep)) {
            // set the owning side to null (unless already changed)
            if ($mediatorParticipantStep->getStep() === $this) {
                $mediatorParticipantStep->setStep(step: null);
            }
        }

        return $this;
    }

    public function getSubType(): string
    {
        return $this->subType;
    }

    public function setSubType(string $subType): self
    {
        $this->subType = $subType;

        return $this;
    }

    /**
     * @return Collection<int, ProposalSelectionVote>
     */
    public function getSelectionVotes(): Collection
    {
        return $this->selectionVotes;
    }

    /**
     * @param Collection<int, ProposalSelectionVote> $votes
     *
     * @return $this
     */
    public function setSelectionVotes(Collection $votes): self
    {
        $this->selectionVotes = $votes;

        return $this;
    }

    public function addSelectionVote(ProposalSelectionVote $selectionVote): self
    {
        if (!$this->selectionVotes->contains(element: $selectionVote)) {
            $this->selectionVotes->add($selectionVote);
        }

        return $this;
    }

    public function getVoteButtonIcon(): string
    {
        return $this->voteButtonIcon;
    }

    public function setVoteButtonIcon(string $voteButtonIcon = VoteButtonIcon::THUMB_UP): self
    {
        $this->voteButtonIcon = $voteButtonIcon;

        return $this;
    }

    public function getActionButtonLabel(): string
    {
        return $this->actionButtonLabel;
    }

    public function setActionButtonLabel(string $actionButtonLabel = ActionButtonLabel::VOTE): self
    {
        $this->actionButtonLabel = $actionButtonLabel;

        return $this;
    }
}
