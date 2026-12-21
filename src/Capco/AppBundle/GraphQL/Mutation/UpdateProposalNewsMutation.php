<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostTranslation;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Form\ProposalPostType;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Mailer\Message\AbstractMessage;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateProposalNewsMutation implements MutationInterface
{
    use MutationTrait;

    final public const POST_NOT_FOUND = 'POST_NOT_FOUND';
    final public const ACCESS_DENIED = 'ACCESS_DENIED';
    final public const INVALID_DATA = 'INVALID_DATA';
    final public const PROPOSAL_NOT_FOUND = 'PROPOSAL_NOT_FOUND';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly LoggerInterface $logger,
        private readonly Publisher $publisher
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $proposalPost = $this->getPost(input: $input, viewer: $viewer);
            $proposalPost = $this->updateProposalNews(input: $input, proposalPost: $proposalPost);

            /** @var Proposal $firstProposal */
            $firstProposal = $proposalPost->getProposals()->first();
            if (!$firstProposal) {
                throw new UserError(message: self::PROPOSAL_NOT_FOUND);
            }

            /** @var ProposalFormNotificationConfiguration $config */
            $config = $firstProposal
                ->getProposalForm()
                ->getNotificationsConfiguration()
            ;

            if ($config->isOnProposalNewsUpdate()) {
                $this->publisher->publish(
                    messageType: 'proposal_news.update',
                    message: new Message(body: json_encode(value: ['proposalNewsId' => $proposalPost->getId()]))
                );
            }

            return ['proposalPost' => $proposalPost, 'errorCode' => null];
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }
    }

    private function getPost(Arg $input, User $viewer): Post
    {
        $proposalPostGlobalId = $input->offsetGet(offset: 'postId');
        $proposalPost = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalPostGlobalId, userOrAnon: $viewer);
        if (!$proposalPost || !$proposalPost instanceof Post) {
            $this->logger->error(message: 'Unknown post with id: ' . $proposalPostGlobalId);

            throw new UserError(message: self::POST_NOT_FOUND);
        }
        if (!$proposalPost->isAuthor(author: $viewer) && !$viewer->isAdmin()) {
            throw new UserError(message: self::ACCESS_DENIED);
        }

        return $proposalPost;
    }

    private function updateProposalNews(Arg $input, Post $proposalPost): Post
    {
        $values = $input->getArrayCopy();
        unset($values['postId']);
        $form = $this->formFactory->create(type: ProposalPostType::class, data: $proposalPost);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw new UserError(message: self::INVALID_DATA);
        }

        LocaleUtils::indexTranslations(values: $values);

        $translations = $proposalPost->getTranslations();

        /** @var PostTranslation $translation */
        foreach ($translations as $translation) {
            if (isset($values['translations'][$translation->getLocale()]['title'])) {
                $translation->setTitle(title: $values['translations'][$translation->getLocale()]['title']);
            }
            if (isset($values['translations'][$translation->getLocale()]['body'])) {
                $translation->setBody(
                    body: AbstractMessage::escape(
                        string: $values['translations'][$translation->getLocale()]['body']
                    )
                );
            }
            if (isset($values['translations'][$translation->getLocale()]['abstract'])) {
                $translation->setAbstract(
                    abstract: $values['translations'][$translation->getLocale()]['abstract']
                );
            }
            $this->em->flush();
        }
        $firstProposal = $proposalPost->getProposals()->first();
        if (!$firstProposal) {
            throw new UserError(message: self::PROPOSAL_NOT_FOUND);
        }

        $this->em->flush();

        return $proposalPost;
    }
}
