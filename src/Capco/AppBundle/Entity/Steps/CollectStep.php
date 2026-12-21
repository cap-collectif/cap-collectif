<?php

namespace Capco\AppBundle\Entity\Steps;

use Capco\AppBundle\Entity\CollectStepImapServerConfig;
use Capco\AppBundle\Entity\Interfaces\DefaultStatusInterface;
use Capco\AppBundle\Entity\Interfaces\ParticipativeStepInterface;
use Capco\AppBundle\Entity\Interfaces\SluggableInterface;
use Capco\AppBundle\Entity\Interfaces\VotableStepInterface;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Enum\ActionButtonLabel;
use Capco\AppBundle\Enum\ProposalSort;
use Capco\AppBundle\Enum\VoteButtonIcon;
use Capco\AppBundle\Traits\AllowAuthorsToAddNewsTrait;
use Capco\AppBundle\Traits\ProposalArchivedTrait;
use Capco\AppBundle\Traits\SecretBallotTrait;
use Capco\AppBundle\Traits\TimelessStepTrait;
use Capco\AppBundle\Traits\VoteThresholdTrait;
use Capco\AppBundle\Traits\VoteTypeTrait;
use Capco\AppBundle\Validator\Constraints as CapcoAssert;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Table(name="collect_step")
 *
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\CollectStepRepository")
 *
 * @CapcoAssert\VoteMin
 */
class CollectStep extends AbstractStep implements SluggableInterface, ParticipativeStepInterface, VotableStepInterface, DefaultStatusInterface, ProposalStepInterface
{
    use AllowAuthorsToAddNewsTrait;
    use ProposalArchivedTrait;
    use SecretBallotTrait;
    use TimelessStepTrait;
    use VoteThresholdTrait;
    use VoteTypeTrait;

    final public const TYPE = 'collect';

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
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\ProposalForm", mappedBy="step", cascade={"persist"})
     */
    private ?ProposalForm $proposalForm = null;

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\Status", cascade={"persist", "remove"})
     *
     * @ORM\JoinColumn(name="default_status_id", nullable=true, onDelete="SET NULL")
     */
    private ?Status $defaultStatus = null;

    /**
     * @ORM\Column(name="private", type="boolean", nullable=false)
     */
    private bool $private = false;

    /**
     * @ORM\Column(name="default_sort", type="string", nullable=false)
     *
     * @Assert\Choice(choices={"old","last","votes","least-votes","comments","random", "cheap", "expensive"})
     */
    private string $defaultSort = ProposalSort::RANDOM;

    /**
     * @var Collection<int, ProposalCollectVote>
     *
     * @ORM\OneToMany(targetEntity=ProposalCollectVote::class, mappedBy="collectStep")
     */
    private Collection $collectVotes;

    /**
     * @ORM\OneToOne(targetEntity=CollectStepImapServerConfig::class, mappedBy="collectStep", cascade={"persist", "remove"})
     */
    private ?CollectStepImapServerConfig $collectStepImapServerConfig = null;

    /**
     * @ORM\Column(name="is_collect_by_email_enabled", type="boolean", nullable=false, options={"default":0})
     */
    private bool $isCollectByEmailEnabled = false;

    /**
     * @ORM\Column(name="is_vocal_contribution_enabled", type="boolean", nullable=false, options={"default":0})
     */
    private bool $isVocalContributionEnabled = false;

    /**
     * @ORM\Column(name="is_proposal_moderation_enabled", type="boolean", nullable=false, options={"default":0})
     */
    private bool $isProposalModerationEnabled = false;

    /**
     * @ORM\Column(name="vote_button_icon", type="string", nullable=false, options={"default": "thumb_up"})
     */
    private string $voteButtonIcon = VoteButtonIcon::THUMB_UP;

    /**
     * @ORM\Column(name="action_button_label", type="string", nullable=false, options={"default": "vote"})
     */
    private string $actionButtonLabel = ActionButtonLabel::VOTE;

    /**
     * @ORM\Column(name="prevent_proposal_edit", type="boolean", nullable=false, options={"default":0})
     */
    private bool $preventProposalEdit = false;

    /**
     * @ORM\Column(name="prevent_proposal_delete", type="boolean", nullable=false, options={"default":0})
     */
    private bool $preventProposalDelete = false;

    public function __clone()
    {
        if ($this->id) {
            parent::__clone();
            if ($proposalForm = $this->getProposalForm()) {
                $clonedProposalForm = clone $proposalForm;
                $clonedProposalForm->setStep(step: $this);
                $this->proposalForm = $clonedProposalForm;
            }
        }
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

    public function getProposalForm(): ?ProposalForm
    {
        return $this->proposalForm;
    }

    /**
     * @return null|string
     */
    public function getProposalFormId()
    {
        return $this->proposalForm ? $this->proposalForm->getId() : null;
    }

    public function setProposalForm(?ProposalForm $proposalForm = null): self
    {
        if ($this->proposalForm) {
            $this->proposalForm->setStep(step: null);
        }

        if ($proposalForm) {
            $proposalForm->setStep(step: $this);
        }

        $this->proposalForm = $proposalForm;

        return $this;
    }

    public function isPrivate(): bool
    {
        return $this->private;
    }

    public function setPrivate(bool $private): self
    {
        $this->private = $private;

        return $this;
    }

    public function getDefaultSort(): string
    {
        return $this->defaultSort;
    }

    public function setDefaultSort(string $defaultSort): self
    {
        $this->defaultSort = $defaultSort;

        return $this;
    }

    // **************************** Custom methods *******************************

    public function getType(): string
    {
        return self::TYPE;
    }

    public function isCollectStep(): bool
    {
        return true;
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
     * @return Collection<int, ProposalCollectVote >
     */
    public function getCollectVotes(): Collection
    {
        return $this->collectVotes;
    }

    /**
     * @param Collection<int, ProposalCollectVote > $votes
     *
     * @return $this
     */
    public function setCollectVotes(Collection $votes): self
    {
        $this->collectVotes = $votes;

        return $this;
    }

    public function addSelectionVote(ProposalCollectVote $selectionVote): self
    {
        if (!$this->collectVotes->contains(element: $selectionVote)) {
            $this->collectVotes->add($selectionVote);
        }

        return $this;
    }

    public function getCollectStepImapServerConfig(): ?CollectStepImapServerConfig
    {
        return $this->collectStepImapServerConfig;
    }

    public function setCollectStepImapServerConfig(?CollectStepImapServerConfig $collectStepImapServerConfig): self
    {
        // unset the owning side of the relation if necessary
        if (null === $collectStepImapServerConfig && null !== $this->collectStepImapServerConfig) {
            $this->collectStepImapServerConfig->setCollectStep(collectStep: null);
        }

        // set the owning side of the relation if necessary
        if (null !== $collectStepImapServerConfig && $collectStepImapServerConfig->getCollectStep() !== $this) {
            $collectStepImapServerConfig->setCollectStep(collectStep: $this);
        }

        $this->collectStepImapServerConfig = $collectStepImapServerConfig;

        return $this;
    }

    public function isCollectByEmailEnabled(): bool
    {
        return $this->isCollectByEmailEnabled;
    }

    public function setIsCollectByEmailEnabled(bool $isCollectByEmailEnabled): self
    {
        $this->isCollectByEmailEnabled = $isCollectByEmailEnabled;

        return $this;
    }

    public function isVocalContributionEnabled(): bool
    {
        return $this->isVocalContributionEnabled;
    }

    public function setIsVocalContributionEnabled(bool $isVocalContributionEnabled): self
    {
        $this->isVocalContributionEnabled = $isVocalContributionEnabled;

        return $this;
    }

    public function isProposalModerationEnabled(): bool
    {
        return $this->isProposalModerationEnabled;
    }

    public function setIsProposalModerationEnabled(bool $isProposalModerationEnabled): self
    {
        $this->isProposalModerationEnabled = $isProposalModerationEnabled;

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

    public function getPreventProposalEdit(): bool
    {
        return $this->preventProposalEdit;
    }

    public function setPreventProposalEdit(bool $preventProposalEdit): self
    {
        $this->preventProposalEdit = $preventProposalEdit;

        return $this;
    }

    public function getPreventProposalDelete(): bool
    {
        return $this->preventProposalDelete;
    }

    public function setPreventProposalDelete(bool $preventProposalDelete): self
    {
        $this->preventProposalDelete = $preventProposalDelete;

        return $this;
    }
}
