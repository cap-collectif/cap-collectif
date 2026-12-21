<?php

namespace Capco\AppBundle\GraphQL\Mutation\Mailing;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\MailingListUser;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\CreateMailingListErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\AppBundle\Security\MailingListVoter;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class CreateMailingListMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIDResolver,
        private readonly ProjectRepository $projectRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly SettableOwnerResolver $settableOwnerResolver
    ) {}

    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $error = null;
        $mailingList = null;

        try {
            $mailingList = $this->createMailingList(input: $input, viewer: $viewer);
            $this->entityManager->persist($mailingList);
            $this->entityManager->flush();
        } catch (UserError $userError) {
            $error = $userError->getMessage();
        } catch (\RuntimeException) {
            $error = 'internal server error';
        }

        return compact('mailingList', 'error');
    }

    public function isGranted(): bool
    {
        return $this->authorizationChecker->isGranted(MailingListVoter::CREATE, new MailingList());
    }

    /**
     * @param array<ContributorInterface> $contributors
     */
    public function addContributors(MailingList $mailingList, array $contributors): void
    {
        foreach ($contributors as $contributor) {
            $mailingListUser = new MailingListUser();
            $mailingListUser->setMailingList(mailingList: $mailingList);
            $mailingListUser->setContributor(contributor: $contributor);
            $this->entityManager->persist($mailingListUser);
        }
    }

    private function createMailingList(Argument $input, User $viewer): MailingList
    {
        $users = $this->getUsers(input: $input);
        $project = $this->getProject(input: $input);

        $mailingList = new MailingList();
        $mailingList->setName(name: $input->offsetGet(offset: 'name'));
        $this->addContributors(mailingList: $mailingList, contributors: $users);
        $mailingList->setOwner(
            owner: $this->settableOwnerResolver->__invoke(ownerId: $input->offsetGet(offset: 'owner'), viewer: $viewer)
        );
        $mailingList->setProject(project: $project);
        $mailingList->setCreator(creator: $viewer);

        return $mailingList;
    }

    /**
     * @return non-empty-list<ContributorInterface>
     */
    private function getUsers(Argument $input): array
    {
        $users = [];
        $userIds = $input->offsetGet(offset: 'userIds') ?? [];
        foreach ($userIds as $globalId) {
            $contributor = $this->globalIDResolver->resolve(uuidOrGlobalId: $globalId);
            if (!$contributor instanceof ContributorInterface) {
                throw new UserError(message: CreateMailingListErrorCode::ID_NOT_FOUND_USER);
            }

            if (!$contributor->isConsentInternalCommunication() || !empty($contributor->getConfirmationToken())) {
                continue;
            }

            $users[] = $contributor;
        }
        if (empty($users)) {
            throw new UserError(message: CreateMailingListErrorCode::EMPTY_USERS);
        }

        return $users;
    }

    private function getProject(Argument $input): ?Project
    {
        if (null === $input->offsetGet(offset: 'project')) {
            return null;
        }

        $projectId = GlobalId::fromGlobalId(globalId: $input->offsetGet(offset: 'project'))['id'];
        if (null === $projectId) {
            throw new UserError(message: CreateMailingListErrorCode::ID_NOT_FOUND_PROJECT);
        }

        $project = $this->projectRepository->find(id: $projectId);
        if (
            null === $project
            || !$this->authorizationChecker->isGranted(ProjectVoter::VIEW, $project)
        ) {
            throw new UserError(message: CreateMailingListErrorCode::ID_NOT_FOUND_PROJECT);
        }

        return $project;
    }
}
