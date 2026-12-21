<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Factory\PostAuthorFactory;
use Capco\AppBundle\Form\PostType;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\PostVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdatePostMutation implements MutationInterface
{
    use MutationTrait;

    final public const INVALID_FORM = 'INVALID_FORM';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly PostAuthorFactory $postAuthorFactory,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $id = $input->offsetGet(offset: 'id');
        $post = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);
        $data = $input->getArrayCopy();
        unset($data['authors'], $data['id']);
        $authorsId = $input->offsetGet(offset: 'authors');

        LocaleUtils::indexTranslations(values: $data);

        $authors = $this->postAuthorFactory->findOrCreatePostAuthors(post: $post, authorsId: $authorsId, viewer: $viewer);
        $data['authors'] = $authors;

        $form = $this->formFactory->create(type: PostType::class, data: $post);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

            return ['post' => null, 'errorCode' => self::INVALID_FORM];
        }

        $this->em->flush();

        return ['post' => $post];
    }

    public function isGranted(string $postId, User $viewer): bool
    {
        $post = $this->globalIdResolver->resolve(uuidOrGlobalId: $postId, userOrAnon: $viewer);

        if ($post) {
            return $this->authorizationChecker->isGranted(PostVoter::EDIT, $post);
        }

        return false;
    }
}
