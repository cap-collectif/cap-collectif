<?php

namespace Capco\AppBundle\Form\Persister;

use Capco\AppBundle\GraphQL\Mutation\ProposalForm\CreateProposalFormMutation;
use Capco\AppBundle\GraphQL\Mutation\ProposalForm\UpdateProposalFormMutation;
use Capco\AppBundle\GraphQL\Mutation\ProposalForm\UpdateProposalFormNotificationsConfiguration;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;

class PreConfigureProjectProposalFormPersister
{
    public function __construct(
        private readonly CreateProposalFormMutation $createProposalFormMutation,
        private readonly UpdateProposalFormMutation $updateProposalFormMutation,
        private readonly UpdateProposalFormNotificationsConfiguration $updateProposalFormNotificationsConfigurationMutation
    ) {}

    public function addProposalForm(array $proposalFormsInput, string $ownerId, User $viewer, bool $toLogUserAction = true): array
    {
        if (empty($proposalFormsInput)) {
            return [];
        }
        $proposalFormTitleToIdMap = [];

        foreach ($proposalFormsInput as $proposalFormInput) {
            $notifications = $proposalFormInput['notifications'] ?? null;
            unset($proposalFormInput['notifications']);

            ['proposalForm' => $proposalForm] = $this->createProposalFormMutation->__invoke(
                input: new Argument(rawArguments: ['input' => ['title' => $proposalFormInput['title'], 'owner' => $ownerId]]),
                viewer: $viewer,
                toLogUserAction: $toLogUserAction
            );

            unset($proposalFormInput['title']);
            $proposalFormInput['proposalFormId'] = $proposalForm->getId();

            $this->updateProposalFormMutation->__invoke(
                input: new Argument(rawArguments: ['input' => $proposalFormInput]),
                viewer: $viewer
            );

            if ($notifications) {
                if ($viewer->isOrganizationMember()) {
                    $notifications['email'] = $viewer->getEmail();
                }
                $this->updateProposalFormNotificationsConfigurationMutation->__invoke(
                    input: new Argument(rawArguments: [
                        'input' => [
                            ...$notifications,
                            'proposalFormId' => $proposalForm->getId(),
                        ],
                    ]),
                    viewer: $viewer
                );
            }

            $proposalFormTitleToIdMap[$proposalForm->getTitle()] = $proposalForm->getId();
        }

        return $proposalFormTitleToIdMap;
    }
}
