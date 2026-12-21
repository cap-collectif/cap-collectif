<?php

namespace Capco\AppBundle\Enum;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Exception\ViewConfigurationException;

class ViewConfiguration implements EnumType
{
    final public const GRID = 'GRID';
    final public const LIST = 'LIST';
    final public const MAP = 'MAP';

    final public const ALL = [self::GRID, self::LIST, self::MAP];

    public static function checkProposalForm(ProposalForm $proposalForm): void
    {
        if (
            !$proposalForm->isGridViewEnabled()
            && !$proposalForm->isListViewEnabled()
            && !$proposalForm->isMapViewEnabled()
        ) {
            throw new ViewConfigurationException(message: ViewConfigurationException::NO_VIEW_ACTIVE);
        }
    }

    public static function updateStepsFromProposal(ProposalForm $proposalForm): void
    {
        if ($proposalForm->getStep()) {
            self::updateOneStepFromItsProposal(proposalForm: $proposalForm, step: $proposalForm->getStep());
        }
        if ($proposalForm->getProject()) {
            foreach ($proposalForm->getProject()->getSteps() as $projectStep) {
                if (
                    $projectStep->getStep() instanceof CollectStep
                    || $projectStep->getStep() instanceof SelectionStep
                ) {
                    self::updateOneStepFromItsProposal(proposalForm: $proposalForm, step: $projectStep->getStep());
                }
            }
        }
    }

    public static function isValid($value): bool
    {
        return \in_array(needle: $value, haystack: self::getAvailableTypes(), strict: true);
    }

    /**
     * @return list<string>
     */
    public static function getAvailableTypes(): array
    {
        return self::ALL;
    }

    public static function getAvailableTypesToString(): string
    {
        return implode(separator: ' | ', array: self::getAvailableTypes());
    }

    private static function updateOneStepFromItsProposal(
        ProposalForm $proposalForm,
        AbstractStep $step
    ): void {
        if (
            (self::GRID === $step->getMainView() && !$proposalForm->isGridViewEnabled())
            || (self::LIST === $step->getMainView() && !$proposalForm->isListViewEnabled())
            || (self::MAP === $step->getMainView() && !$proposalForm->isMapViewEnabled())
        ) {
            if ($proposalForm->isGridViewEnabled()) {
                $step->setMainView(mainView: self::GRID);
            } elseif ($proposalForm->isListViewEnabled()) {
                $step->setMainView(mainView: self::LIST);
            } elseif ($proposalForm->isMapViewEnabled()) {
                $step->setMainView(mainView: self::MAP);
            }
        }
    }
}
