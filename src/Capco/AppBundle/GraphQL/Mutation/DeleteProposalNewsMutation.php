<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\HttpFoundation\RequestStack;

class DeleteProposalNewsMutation implements MutationInterface
{
    use MutationTrait;

    final public const POST_NOT_FOUND = 'POST_NOT_FOUND';
    final public const ACCESS_DENIED = 'ACCESS_DENIED';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly LoggerInterface $logger,
        private readonly Publisher $publisher,
        private readonly ProposalUrlResolver $proposalUrlResolver,
        private readonly RequestStack $requestStack
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $proposalPost = $this->getPost(input: $input, viewer: $viewer);
            $id = $input->offsetGet(offset: 'postId');
            $proposal = $proposalPost->getProposals()->first();
            if (!$proposal) {
                throw new UserError(message: UpdateProposalNewsMutation::PROPOSAL_NOT_FOUND);
            }
            $proposalName = $proposal->getTitle();
            $projectName = $proposal->getProject()->getTitle();
            $proposalPostAuthor = $proposalPost
                ->getAuthorsObject()
                ->first()
                ->getDisplayname()
            ;
            $proposalUrl = $this->proposalUrlResolver->__invoke(
                proposal: $proposalPost->getProposals()->first(),
                requestStack: $this->requestStack
            );

            /** @var ProposalFormNotificationConfiguration $config */
            $config = $proposalPost
                ->getProposals()
                ->first()
                ->getProposalForm()
                ->getNotificationsConfiguration()
            ;
            $this->em->remove($proposalPost);
            $this->em->flush();

            if ($config->isOnProposalNewsDelete()) {
                $this->publisher->publish(
                    messageType: 'proposal_news.delete',
                    message: new Message(
                        body: json_encode(value: [
                            'postId' => $id,
                            'proposalName' => $proposalName,
                            'projectName' => $projectName,
                            'postAuthor' => $proposalPostAuthor,
                        ])
                    )
                );
            }

            return ['postId' => $id, 'proposalUrl' => $proposalUrl, 'errorCode' => null];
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
}
