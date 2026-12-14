<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\ProjectAuthorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class ProjectAuthorTransformer
{
    private ?Project $project = null;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ProjectAuthorRepository $projectAuthorRepository
    ) {}

    public function setProject(Project $project): self
    {
        $this->project = $project;

        return $this;
    }

    public function transformUsers(array $usersGlobalId): array
    {
        $data = [];
        foreach ($usersGlobalId as $userId) {
            $author = $this->globalIdResolver->resolve(uuidOrGlobalId: $userId, userOrAnon: null);
            if (!$author instanceof Author) {
                throw new BadRequestHttpException(message: 'Sorry, please retry.');
            }

            $projectAuthor = $this->projectAuthorRepository->findOneByUserOrOrganization(
                project: $this->project,
                author: $author
            );
            if (!$projectAuthor) {
                $projectAuthor = new ProjectAuthor();
                $projectAuthor->setAuthor(author: $author);
                $projectAuthor->setProject(project: $this->project);

                $this->em->persist($projectAuthor);
                $this->em->flush();
                $projectAuthor = $this->projectAuthorRepository->findOneByUserOrOrganization(
                    project: $this->project,
                    author: $author
                );
            }
            $data[] = $projectAuthor->getId();
        }

        return $data;
    }
}
