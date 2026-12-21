<?php

namespace Capco\AppBundle\GraphQL\Mutation\ProposalForm;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class DuplicateProposalFormMutation extends AbstractProposalFormMutation
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $entityManager,
        GlobalIdResolver $globalIdResolver,
        private readonly TranslatorInterface $translator,
        AuthorizationCheckerInterface $authorizationChecker
    ) {
        parent::__construct(em: $entityManager, globalIdResolver: $globalIdResolver, authorizationChecker: $authorizationChecker);
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $id = $input->offsetGet(offset: 'id');
            $proposalForm = $this->getProposalForm(id: $id, viewer: $viewer);

            $clone = $this->cloneProposalForm(model: $proposalForm);
            $this->resetTitle(old: $proposalForm, clone: $clone);
            $this->setOwner(clone: $clone, viewer: $viewer);

            $proposalFormEvaluationForm = $clone->getEvaluationForm();
            $analysisConfigurationEvaluationForm = $clone->getAnalysisConfiguration() ? $clone->getAnalysisConfiguration()->getEvaluationForm() : null;

            if ($proposalFormEvaluationForm) {
                $this->updateEvaluationForm(evaluationForm: $proposalFormEvaluationForm);
            }

            if ($analysisConfigurationEvaluationForm) {
                $this->updateEvaluationForm(evaluationForm: $analysisConfigurationEvaluationForm);
            }

            $this->em->persist($clone);
            $this->em->flush();
        } catch (UserError $error) {
            return ['error' => $error->getMessage()];
        }

        return ['duplicatedProposalForm' => $clone];
    }

    /**
     * @TODO : Add a title as optional input.
     */
    private function resetTitle(ProposalForm $old, ProposalForm $clone): void
    {
        $clone->setTitle(title: $this->translator->trans(id: 'copy-of') . ' ' . $old->getTitle());
        $clone->setSlug(slug: 'copy-of' . $old->getSlug());
    }

    private function setOwner(ProposalForm $clone, User $viewer): void
    {
        $clone->setOwner(owner: $viewer);
    }

    private function cloneProposalForm(ProposalForm $model): ProposalForm
    {
        // proposalForm:__clone is overridden and will do all the job
        return clone $model;
    }

    private function updateEvaluationForm(Questionnaire $evaluationForm): void
    {
        $evaluationForm->setSlug(slug: 'copy-of-' . $evaluationForm->getSlug());
        $evaluationForm->setTitle(title: $this->translator->trans(id: 'copy-of') . ' ' . $evaluationForm->getTitle());
    }
}
