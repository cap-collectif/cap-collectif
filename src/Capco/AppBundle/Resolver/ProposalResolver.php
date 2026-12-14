<?php

namespace Capco\AppBundle\Resolver;

use Box\Spout\Common\Exception\SpoutException;
use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\WriterInterface;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\Resolver\User\ContributorNameResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class ProposalResolver
{
    final public const FOLLOWER_HEADER = [
        'id',
        'email',
        'username',
        'firstname',
        'lastname',
        'followedAt',
        'userType_name',
        'url',
    ];
    final public const FOLLOWER_FILE_EXPORT_NAME = 'followers_%proposal%_%date%';

    protected $em;
    protected $rootDir;
    protected $userUrlResolver;
    protected $logger;

    public function __construct(
        EntityManagerInterface $entityManager,
        string $rootDir,
        UserUrlResolver $userUrlResolver,
        LoggerInterface $logger,
        private readonly ContributorNameResolver $contributorNameResolver
    ) {
        $this->em = $entityManager;
        $this->rootDir = $rootDir;
        $this->userUrlResolver = $userUrlResolver;
        $this->logger = $logger;
    }

    public function exportProposalFollowers(Proposal $proposal, string $fileType = Type::CSV): array
    {
        $proposalFollowers = $proposal->getFollowers();
        $followers = [];

        /** @var Follower $follower */
        foreach ($proposalFollowers as $key => $follower) {
            $userFollower = $follower->getUser();
            $followers[$key]['id'] = $userFollower->getId();
            $followers[$key]['email'] = $userFollower->getEmail();
            $followers[$key]['username'] = $this->contributorNameResolver->resolveUsername(contributor: $userFollower);
            $followers[$key]['firstname'] = $userFollower->getFirstname();
            $followers[$key]['lastname'] = $userFollower->getLastname();
            $followers[$key]['followedAt'] = $follower->getFollowedAt()->format(format: 'd-m-Y H:i:s');
            $followers[$key]['userType_name']
                = null !== $userFollower->getUserType()
                    ? $userFollower->getUserType()->getName()
                    : 'NONE';
            $followers[$key]['url'] = $this->userUrlResolver->__invoke($userFollower);
        }
        $path = $this->rootDir . '/public/export/';
        $proposalSlug = $proposal->getSlug();
        $date = new \DateTime();
        $date = $date->format(format: 'd-m-Y-His');
        $filename = str_replace(search: '%proposal%', replace: $proposalSlug, subject: self::FOLLOWER_FILE_EXPORT_NAME);
        $filename = str_replace(search: '%date%', replace: $date, subject: $filename);
        $filename = $filename . '.' . $fileType;
        $absolutePath = $path . $filename;
        $writer = '';

        try {
            /** @var WriterInterface $writer */
            $writer = WriterEntityFactory::createWriter(writerType: $fileType);
            $writer->openToFile(outputFilePath: $absolutePath);
            $writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: self::FOLLOWER_HEADER));
            $writer->addRows(rows: $followers);
        } catch (SpoutException $spoutException) {
            $this->logger->addError(__METHOD__ . $spoutException->getMessage());
        }
        if ($writer instanceof WriterInterface) {
            $writer->close();
        }
        $content = file_get_contents(filename: $absolutePath);
        $this->deleteFile(filename: $absolutePath);

        return ['content' => $content, 'filename' => $filename, 'absolutePath' => $absolutePath];
    }

    public function deleteFile(string $filename): bool
    {
        if (file_exists(filename: $filename)) {
            return unlink(filename: $filename);
        }

        return false;
    }
}
