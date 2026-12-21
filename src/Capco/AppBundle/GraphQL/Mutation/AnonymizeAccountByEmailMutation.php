<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Anonymizer\UserAnonymizer;
use Capco\AppBundle\Enum\AnonymizeAccountByEmailErrorCode;
use Capco\AppBundle\Enum\UserRole;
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
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AnonymizeAccountByEmailMutation extends BaseAccountAnonymizationMutation
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $em,
        TranslatorInterface $translator,
        private readonly UserRepository $userRepository,
        UserGroupRepository $groupRepository,
        RedisStorageHelper $redisStorageHelper,
        MediaProvider $mediaProvider,
        ProposalAuthorDataLoader $proposalAuthorDataLoader,
        LoggerInterface $logger,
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
        UserAnonymizer $userAnonymizer,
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
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $email = $input->offsetGet(offset: 'email');
        $user = $this->userRepository->findOneByCanonicalEmail(email: $email);

        if (!$user) {
            return ['errorCode' => AnonymizeAccountByEmailErrorCode::NON_EXISTING_EMAIL];
        }
        if ($user->hasRole(role: UserRole::ROLE_SUPER_ADMIN)) {
            return ['errorCode' => AnonymizeAccountByEmailErrorCode::ANONYMIZATION_DENIED];
        }

        try {
            $this->anonymizeAccount(user: $user);
            $this->em->refresh($user);
            $this->em->flush();
        } catch (\Exception $e) {
            $this->logger->error(message: $e->getMessage(), context: ['context' => 'anonymize_user_account_by_email']);

            throw new UserError(message: "An error occurred during the user's anonymization");
        }

        return ['email' => $email];
    }
}
