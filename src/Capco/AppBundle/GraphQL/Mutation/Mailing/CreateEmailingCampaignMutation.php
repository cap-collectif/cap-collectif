<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mailing;

use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Mailer\Enum\EmailingCampaignInternalList;
use Capco\AppBundle\Mailer\SenderEmailResolver;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\AppBundle\Security\EmailingCampaignVoter;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class CreateEmailingCampaignMutation extends AbstractEmailingCampaignMutation
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $entityManager,
        AuthorizationCheckerInterface $authorizationChecker,
        private readonly TranslatorInterface $translator,
        private readonly SiteParameterResolver $siteParams,
        private readonly SenderEmailResolver $senderEmailResolver,
        GlobalIdResolver $globalIdResolver,
        private readonly SettableOwnerResolver $settableOwnerResolver
    ) {
        parent::__construct(resolver: $globalIdResolver, entityManager: $entityManager, authorizationChecker: $authorizationChecker);
    }

    public function __invoke(Argument $input, User $viewer): array
    {
        try {
            $this->formatInput(input: $input);
            $this->checkSingleInput(input: $input);
            $emailingCampaign = $this->createDefaultCampaign(viewer: $viewer);
            $emailingCampaign->setOwner(
                owner: $this->settableOwnerResolver->__invoke(ownerId: $input->offsetGet(offset: 'owner'), viewer: $viewer)
            );
            $this->setReceiptIfAny(emailingCampaign: $emailingCampaign, input: $input, viewer: $viewer);

            $this->entityManager->persist($emailingCampaign);
            $this->entityManager->flush();
        } catch (UserError $error) {
            return [
                'emailingCampaign' => null,
                'error' => $error->getMessage(),
            ];
        }

        return compact(var_name: 'emailingCampaign');
    }

    public function isGranted(): bool
    {
        return $this->authorizationChecker->isGranted(
            EmailingCampaignVoter::CREATE,
            new EmailingCampaign()
        );
    }

    private function createDefaultCampaign(User $viewer): EmailingCampaign
    {
        $emailingCampaign = new EmailingCampaign();
        $emailingCampaign->setName(
            name: $this->translator->trans(id: 'global.campaign.new', parameters: [], domain: 'CapcoAppBundle')
        );
        $emailingCampaign->setSenderEmail(senderEmail: $this->senderEmailResolver->__invoke());
        $emailingCampaign->setSenderName(
            senderName: $this->siteParams->getValue(key: 'admin.mail.notifications.send_name')
                ?? $emailingCampaign->getSenderEmail()
        );
        $emailingCampaign->setCreator(creator: $viewer);

        return $emailingCampaign;
    }

    private function setReceiptIfAny(
        EmailingCampaign $emailingCampaign,
        Argument $input,
        User $viewer
    ): EmailingCampaign {
        if ($mailingListId = $input->offsetGet(offset: 'mailingList')) {
            $this->setMailingList(emailingCampaign: $emailingCampaign, mailingListId: $mailingListId, viewer: $viewer);
        }
        if ($emailingGroupId = $input->offsetGet(offset: 'emailingGroup')) {
            $emailingCampaign->setEmailingGroup(emailingGroup: $this->findGroup(globalId: $emailingGroupId, viewer: $viewer));
        }
        if ($projectId = $input->offsetGet(offset: 'project')) {
            $emailingCampaign->setProject(project: $this->findProject(globalId: $projectId, viewer: $viewer));
        }

        return $emailingCampaign;
    }

    private function setMailingList(
        EmailingCampaign $emailingCampaign,
        string $mailingListId,
        User $viewer
    ): void {
        if ($viewer->isAdmin() && \in_array(needle: $mailingListId, haystack: EmailingCampaignInternalList::ALL)) {
            $emailingCampaign->setMailingInternal(mailingInternal: $mailingListId);
        } else {
            $mailingList = $this->findMailingList(globalId: $mailingListId, viewer: $viewer);
            $emailingCampaign->setMailingList(mailingList: $mailingList);
            $mailingList->setIsDeletable(isDeletable: false);
        }
    }
}
