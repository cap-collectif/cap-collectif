<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Factory\PostAuthorFactory;
use Capco\AppBundle\Form\PostType;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\AppBundle\Security\PostVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class CreatePostMutation implements MutationInterface
{
    use MutationTrait;

    final public const INVALID_FORM = 'INVALID_FORM';
    final public const INVALID_OWNER = 'INVALID_OWNER';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly SettableOwnerResolver $settableOwnerResolver,
        private readonly PostAuthorFactory $postAuthorFactory,
        private readonly Indexer $indexer,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $post = Post::create(creator: $viewer);
        $data = $input->getArrayCopy();

        try {
            $owner = $this->getOwner(ownerId: $data['owner'] ?? null, viewer: $viewer);
            $post->setOwner(owner: $owner);
        } catch (UserError) {
            throw new UserError(message: self::INVALID_OWNER);
        }

        if (isset($data['authors'])) {
            $authorsId = $data['authors'];
            $postAuthors = $this->postAuthorFactory->findOrCreatePostAuthors(
                post: $post,
                authorsId: $authorsId,
                viewer: $viewer
            );
            $data['authors'] = $postAuthors;
        }

        if (isset($data['owner'])) {
            unset($data['owner']);
        }

        LocaleUtils::indexTranslations(values: $data);
        $form = $this->formFactory->create(type: PostType::class, data: $post);
        $form->submit(submittedData: $data, clearMissing: false);
        if (!$form->isValid()) {
            return ['post' => null, 'errorCode' => self::INVALID_FORM];
        }

        $this->em->persist($post);

        try {
            $this->em->flush();
        } catch (\Exception $e) {
            $this->logger->error(
                message: __METHOD__ . ' => ' . $e->getErrorCode() . ' : ' . $e->getMessage()
            );

            throw new BadRequestHttpException(message: 'Sorry, please retry.');
        }

        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $post), identifier: $post->getId());
        $this->indexer->finishBulk();

        return ['post' => $post, 'errorCode' => null];
    }

    public function isGranted(): bool
    {
        return $this->authorizationChecker->isGranted(PostVoter::CREATE, new Post());
    }

    public function getOwner(?string $ownerId, User $viewer): Owner
    {
        return $this->settableOwnerResolver->__invoke(ownerId: $ownerId, viewer: $viewer);
    }
}
