<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Anonymizer\UserAnonymizer;
use Capco\AppBundle\Enum\DeleteAccountType;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalAuthorDataLoader;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\AbstractResponseRepository;
use Capco\AppBundle\Repository\CommentRepository;
use Capco\AppBundle\Repository\EventRepository;
use Capco\AppBundle\Repository\HighlightedContentRepository;
use Capco\AppBundle\Repository\MailingListRepository;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Repository\MediaResponseRepository;
use Capco\AppBundle\Repository\NewsletterSubscriptionRepository;
use Capco\AppBundle\Repository\ProposalEvaluationRepository;
use Capco\AppBundle\Repository\ReportingRepository;
use Capco\AppBundle\Repository\UserGroupRepository;
use Capco\AppBundle\Repository\ValueResponseRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class DeleteAccountMutation extends BaseAccountAnonymizationMutation
{
    use MutationTrait;

    final public const CANNOT_DELETE_SUPER_ADMIN = 'CANNOT_DELETE_SUPER_ADMIN';
    final public const CANNOT_FIND_USER = 'Can not find this userId !';

    public function __construct(
        EntityManagerInterface $em,
        TranslatorInterface $translator,
        private readonly UserRepository $userRepository,
        UserGroupRepository $groupRepository,
        RedisStorageHelper $redisStorageHelper,
        MediaProvider $mediaProvider,
        ProposalAuthorDataLoader $proposalAuthorDataLoader,
        CommentRepository $commentRepository,
        ProposalEvaluationRepository $proposalEvaluationRepository,
        AbstractResponseRepository $abstractResponseRepository,
        NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        MediaRepository $mediaRepository,
        MediaResponseRepository $mediaResponseRepository,
        ValueResponseRepository $valueResponseRepository,
        ReportingRepository $reportingRepository,
        EventRepository $eventRepository,
        HighlightedContentRepository $highlightedContentRepository,
        MailingListRepository $mailingListRepository,
        LoggerInterface $logger,
        UserAnonymizer $userAnonymizer,
        private readonly SessionInterface $session,
        SendInBluePublisher $sendInBluePublisher
    ) {
        parent::__construct(
            em: $em,
            mediaProvider: $mediaProvider,
            translator: $translator,
            redisStorageHelper: $redisStorageHelper,
            groupRepository: $groupRepository,
            proposalAuthorDataLoader: $proposalAuthorDataLoader,
            commentRepository: $commentRepository,
            proposalEvaluationRepository: $proposalEvaluationRepository,
            abstractResponseRepository: $abstractResponseRepository,
            newsletterSubscriptionRepository: $newsletterSubscriptionRepository,
            mediaRepository: $mediaRepository,
            mediaResponseRepository: $mediaResponseRepository,
            valueResponseRepository: $valueResponseRepository,
            reportingRepository: $reportingRepository,
            eventRepository: $eventRepository,
            highlightedContentRepository: $highlightedContentRepository,
            mailingListRepository: $mailingListRepository,
            logger: $logger,
            userAnonymizer: $userAnonymizer,
            sendInBluePublisher: $sendInBluePublisher
        );
    }

    /**
     * @return array<string, string>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $user = $this->getUser(input: $input, viewer: $viewer);
        $userId = GlobalId::toGlobalId(type: 'User', id: $user->getId());
        if (!$viewer->isSuperAdmin() && $user->isSuperAdmin()) {
            return ['errorCode' => self::CANNOT_DELETE_SUPER_ADMIN, 'userId' => $userId];
        }

        $this->deleteAccount(deleteType: $input['type'], user: $user);

        $this->session
            ->getFlashBag()
            ->add('success', $this->translator->trans(id: 'deleted-user', parameters: [], domain: 'CapcoAppBundle'))
        ;

        return ['userId' => $userId];
    }

    public function deleteAccount(string $deleteType, User $user): void
    {
        if (DeleteAccountType::HARD === $deleteType) {
            $this->deleteRemovableContributions(user: $user);
            $this->em->refresh($user);
            $this->eraseRemainingAssociatedContent(user: $user);
        }
        $this->anonymizeAccount(user: $user);
        $this->em->refresh($user);

        $this->em->flush();
    }

    private function getUser(Arg $input, User $viewer): User
    {
        $user = $viewer;

        if ($viewer->isAdmin() && isset($input['userId'])) {
            $userId = GlobalId::fromGlobalId(globalId: $input['userId'])['id'];
            $user = $this->userRepository->find(id: $userId);
            if (!$user) {
                throw new UserError(message: self::CANNOT_FIND_USER);
            }
        }

        return $user;
    }
}
