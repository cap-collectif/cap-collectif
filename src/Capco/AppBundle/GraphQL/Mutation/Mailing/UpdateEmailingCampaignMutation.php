<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mailing;

use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Enum\UpdateEmailingCampaignErrorCode;
use Capco\AppBundle\Form\EmailingCampaignType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Mailer\Enum\EmailingCampaignInternalList;
use Capco\AppBundle\Security\EmailingCampaignVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateEmailingCampaignMutation extends AbstractEmailingCampaignMutation
{
    use MutationTrait;

    // when we set the sendAt date, it must be in more than 5mn to be sure the cron can pass.
    final public const SEND_AT_SECURITY = 5 * 60;

    public function __construct(
        GlobalIdResolver $resolver,
        EntityManagerInterface $entityManager,
        AuthorizationCheckerInterface $authorizationChecker,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver
    ) {
        parent::__construct(resolver: $resolver, entityManager: $entityManager, authorizationChecker: $authorizationChecker);
        $this->entityManager = $entityManager;
    }

    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $error = null;

        try {
            $emailingCampaign = $this->getCampaign(input: $input, viewer: $viewer);
            $this->preventListError(input: $input, emailingCampaign: $emailingCampaign, viewer: $viewer);
            self::handleSendAt(input: $input, emailingCampaign: $emailingCampaign);

            $form = $this->formFactory->create(type: EmailingCampaignType::class, data: $emailingCampaign);
            $data = $input->getArrayCopy();
            unset($data['id']);
            $form->submit(submittedData: $data);

            $this->entityManager->flush();
        } catch (UserError $exception) {
            $error = $exception->getMessage();
            $emailingCampaign = null;
        }

        return compact('error', 'emailingCampaign');
    }

    public function isGranted(string $emailCampaignId, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        $emailCampaign = $this->globalIdResolver->resolve(uuidOrGlobalId: $emailCampaignId, userOrAnon: $viewer);

        return $this->authorizationChecker->isGranted(EmailingCampaignVoter::EDIT, $emailCampaign);
    }

    private function getCampaign(Argument $input, User $viewer): EmailingCampaign
    {
        $emailingCampaign = $this->findCampaignFromGlobalId(globalId: $input->offsetGet(offset: 'id'), viewer: $viewer);
        if (
            null === $emailingCampaign
            || !$this->authorizationChecker->isGranted(
                EmailingCampaignVoter::EDIT,
                $emailingCampaign
            )
        ) {
            throw new UserError(message: UpdateEmailingCampaignErrorCode::ID_NOT_FOUND);
        }

        if (!$emailingCampaign->isEditable()) {
            throw new UserError(message: UpdateEmailingCampaignErrorCode::NOT_EDITABLE);
        }

        return $emailingCampaign;
    }

    private static function handleSendAt(Argument $input, EmailingCampaign $emailingCampaign): void
    {
        $sendAt = $input->offsetGet(offset: 'sendAt');
        if ($sendAt) {
            if (\is_string(value: $sendAt)) {
                $sendAt = new \DateTime(datetime: $sendAt);
            }
            self::checkSendAt(sendAt: $sendAt);
        }

        $emailingCampaign->setSendAt(sendAt: $sendAt);
    }

    private static function checkSendAt(\DateTime $sendAt): void
    {
        if ($sendAt->getTimestamp() < time() + self::SEND_AT_SECURITY) {
            throw new UserError(message: UpdateEmailingCampaignErrorCode::TOO_LATE);
        }
    }

    private function preventListError(
        Argument $input,
        EmailingCampaign $emailingCampaign,
        User $viewer
    ): void {
        $this->checkSingleInput(input: $input);
        $mailingListGlobalId = $input->offsetGet(offset: 'mailingList');
        $groupListGlobalId = $input->offsetGet(offset: 'emailingGroup');
        $mailingInternal = $input->offsetGet(offset: 'mailingInternal');
        $projectGlobalId = $input->offsetGet(offset: 'project');

        if ($mailingListGlobalId) {
            $this->findMailingList(globalId: $mailingListGlobalId, viewer: $viewer)->addEmailingCampaign(
                emailingCampaign: $emailingCampaign
            );
        }
        if ($groupListGlobalId) {
            $this->findGroup(globalId: $groupListGlobalId, viewer: $viewer);
        }
        if (
            $mailingInternal
            && (!$viewer->isAdmin() || !EmailingCampaignInternalList::isValid(value: $mailingInternal))
        ) {
            throw new UserError(message: UpdateEmailingCampaignErrorCode::ID_NOT_FOUND_MAILING_LIST);
        }
        if ($projectGlobalId) {
            $this->findProject(globalId: $projectGlobalId, viewer: $viewer);
        }
    }
}
