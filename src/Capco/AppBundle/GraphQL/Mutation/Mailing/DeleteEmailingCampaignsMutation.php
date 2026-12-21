<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mailing;

use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Enum\DeleteEmailingCampaignsErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\EmailingCampaignVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class DeleteEmailingCampaignsMutation extends AbstractEmailingCampaignMutation
{
    use MutationTrait;

    public function __construct(
        GlobalIdResolver $resolver,
        EntityManagerInterface $entityManager,
        AuthorizationCheckerInterface $authorizationChecker,
        private readonly GlobalIdResolver $globalIdResolver
    ) {
        parent::__construct(resolver: $resolver, entityManager: $entityManager, authorizationChecker: $authorizationChecker);
    }

    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $error = null;
        $deletedIds = [];
        $archivedIds = [];

        try {
            $campaigns = $this->getEmailingCampaigns(input: $input, viewer: $viewer);

            foreach ($campaigns as $globalId => $campaign) {
                if ($campaign->isEditable()) {
                    $this->freeMailingList(campaign: $campaign);
                    $this->entityManager->remove($campaign);
                    $deletedIds[] = $globalId;
                } else {
                    $campaign->archive();
                    $archivedIds[] = $globalId;
                }
            }
            $this->entityManager->flush();
        } catch (UserError $exception) {
            $error = $exception->getMessage();
        }

        return compact('error', 'deletedIds', 'archivedIds');
    }

    public function isGranted(array $emailCampaignIds, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        foreach ($emailCampaignIds as $emailCampaignId) {
            $emailCampaign = $this->globalIdResolver->resolve(uuidOrGlobalId: $emailCampaignId, userOrAnon: $viewer);
            $canDelete = $this->authorizationChecker->isGranted(
                EmailingCampaignVoter::DELETE,
                $emailCampaign
            );
            if (!$canDelete) {
                return false;
            }
        }

        return true;
    }

    private function freeMailingList(EmailingCampaign $campaign): void
    {
        if ($campaign->getMailingList()) {
            if (
                1
                === $campaign
                    ->getMailingList()
                    ->getEmailingCampaigns()
                    ->count()
            ) {
                $campaign->getMailingList()->setIsDeletable(isDeletable: true);
            }
        }
    }

    /**
     * @return non-empty-array<EmailingCampaign>
     */
    private function getEmailingCampaigns(Argument $input, User $viewer): array
    {
        $emailingCampaigns = [];
        foreach ($input->offsetGet(offset: 'ids') as $globalId) {
            $emailingCampaign = $this->findCampaignFromGlobalId(globalId: $globalId, viewer: $viewer);
            if (
                $emailingCampaign
                && $this->authorizationChecker->isGranted(
                    EmailingCampaignVoter::DELETE,
                    $emailingCampaign
                )
            ) {
                $emailingCampaigns[$globalId] = $emailingCampaign;
            } else {
                throw new UserError(message: DeleteEmailingCampaignsErrorCode::ID_NOT_FOUND);
            }
        }

        if (empty($emailingCampaigns)) {
            throw new UserError(message: DeleteEmailingCampaignsErrorCode::EMPTY);
        }

        return $emailingCampaigns;
    }
}
