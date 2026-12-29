<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Entity\OfficialResponseAuthor;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Enum\ErrorCode\UpdateOfficialResponseErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\ProposalFormVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UpdateOfficialResponseMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $resolver,
        private readonly EntityManagerInterface $em,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    public function __invoke(Argument $input, User $user): array
    {
        $this->formatInput(input: $input);

        try {
            $officialResponse = $this->getOfficialResponse(input: $input, user: $user);
            $this->updateOfficialResponse(officialResponse: $officialResponse, input: $input, user: $user);
            $this->em->flush();
        } catch (UserError $exception) {
            return ['error' => $exception->getMessage()];
        }

        return compact(var_name: 'officialResponse');
    }

    /** @param array{id?: string, proposal: string} $input */
    public function isGranted(array $input, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        /** @var null|Proposal $proposal */
        $proposal = $this->resolver->resolve(uuidOrGlobalId: $input['proposal'], userOrAnon: $viewer);
        if (!$proposal || !$this->isGrantedOnProposal(proposal: $proposal)) {
            return false;
        }

        $officialResponseId = $input['id'] ?? null;
        if (!$officialResponseId) {
            return true;
        }

        /** @var null|OfficialResponse $officialResponse */
        $officialResponse = $this->resolver->resolve(uuidOrGlobalId: $officialResponseId, userOrAnon: $viewer);
        if (!$officialResponse instanceof OfficialResponse) {
            return true;
        }

        return $this->hasAccessToCurrentProposalAndMatchesInputProposal(
            officialResponse: $officialResponse,
            inputProposal: $proposal
        );
    }

    private function isGrantedOnProposal(Proposal $proposal): bool
    {
        return $this->authorizationChecker->isGranted(ProposalFormVoter::EDIT, $proposal->getProposalForm());
    }

    private function hasAccessToCurrentProposalAndMatchesInputProposal(
        OfficialResponse $officialResponse,
        Proposal $inputProposal
    ): bool {
        $currentProposal = $officialResponse->getProposal();
        if (!$currentProposal || !$this->isGrantedOnProposal(proposal: $currentProposal)) {
            return false;
        }

        return $currentProposal->getId() === $inputProposal->getId();
    }

    private function updateOfficialResponse(
        OfficialResponse $officialResponse,
        Argument $input,
        User $user
    ): OfficialResponse {
        $officialResponse->setBody(body: $input->offsetGet(offset: 'body'));
        $officialResponse->setBodyUsingJoditWysiwyg(bodyUsingJoditWysiwyg: $input->offsetGet(offset: 'bodyUsingJoditWysiwyg') ?? false);
        $this->updateOfficialResponsePublication(officialResponse: $officialResponse, input: $input);
        $this->updateOfficialResponseAuthors(
            officialResponse: $officialResponse,
            authorsIds: $input->offsetGet(offset: 'authors'),
            user: $user
        );
        $this->updateOfficialResponseProposal(
            officialResponse: $officialResponse,
            proposalId: $input->offsetGet(offset: 'proposal'),
            user: $user
        );

        return $officialResponse;
    }

    private function updateOfficialResponsePublication(
        OfficialResponse $officialResponse,
        Argument $input
    ): OfficialResponse {
        $officialResponse->setIsPublished(isPublished: $input->offsetGet(offset: 'isPublished'));

        if (!$officialResponse->isPublished() && $input->offsetGet(offset: 'publishedAt')) {
            $publishedAt = $input->offsetGet(offset: 'publishedAt');
            if (!$publishedAt instanceof \DateTime) {
                try {
                    $publishedAt = new \DateTime(datetime: $publishedAt);
                } catch (\Exception) {
                    throw new UserError(message: UpdateOfficialResponseErrorCode::INVALID_DATE);
                }
            }
            $officialResponse->setPublishedAt(publishedAt: $publishedAt);
        }

        return $officialResponse;
    }

    private function updateOfficialResponseAuthors(
        OfficialResponse $officialResponse,
        array $authorsIds,
        User $user
    ): OfficialResponse {
        if (empty($authorsIds)) {
            throw new UserError(message: UpdateOfficialResponseErrorCode::NO_AUTHOR);
        }

        if ($user->isOrganizationMember()) {
            $organization = $this->resolver->resolve(uuidOrGlobalId: $user->getOrganizationId(), userOrAnon: $user);
            $officialResponseAuthor = (new OfficialResponseAuthor())
                ->setAuthor(author: $organization)
                ->setOfficialResponse(officialResponse: $officialResponse)
            ;
            $officialResponse->addAuthor(officialResponseAuthor: $officialResponseAuthor);

            return $officialResponse;
        }

        $officialResponse->getAuthors()->clear();
        foreach ($authorsIds as $authorsId) {
            $author = $this->resolver->resolve(uuidOrGlobalId: $authorsId, userOrAnon: $user);
            if (null === $author) {
                throw new UserError(message: UpdateOfficialResponseErrorCode::AUTHOR_NOT_FOUND);
            }
            $officialResponseAuthor = (new OfficialResponseAuthor())
                ->setAuthor(author: $author)
                ->setOfficialResponse(officialResponse: $officialResponse)
            ;
            $officialResponse->addAuthor(officialResponseAuthor: $officialResponseAuthor);
        }

        return $officialResponse;
    }

    private function updateOfficialResponseProposal(
        OfficialResponse $officialResponse,
        string $proposalId,
        User $user
    ): OfficialResponse {
        $proposal = $this->resolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $user);
        if (null === $proposal) {
            throw new UserError(message: UpdateOfficialResponseErrorCode::PROPOSAL_NOT_FOUND);
        }
        if (
            $proposal->getOfficialResponse()
            && $proposal->getOfficialResponse() !== $officialResponse
        ) {
            throw new UserError(message: UpdateOfficialResponseErrorCode::PROPOSAL_HAS_RESPONSE);
        }
        $officialResponse->setProposal(proposal: $proposal);
        $proposal->setOfficialResponse($officialResponse);

        return $officialResponse;
    }

    private function getOfficialResponse(Argument $input, User $user): OfficialResponse
    {
        if ($input->offsetExists(offset: 'id')) {
            $officialResponse = $this->resolver->resolve(uuidOrGlobalId: $input->offsetGet(offset: 'id'), userOrAnon: $user);
            if (null === $officialResponse) {
                throw new UserError(message: UpdateOfficialResponseErrorCode::ID_NOT_FOUND);
            }
        } else {
            $officialResponse = new OfficialResponse();
            $this->em->persist($officialResponse);
        }

        return $officialResponse;
    }
}
