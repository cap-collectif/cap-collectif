<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Organization\OrganizationSocialNetworks;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\GraphQL\Mutation\Organization\AddOrganizationMutation;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class MigrateProjectAdminToOrganization extends Command
{
    private readonly Connection $connection;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AddOrganizationMutation $addOrganizationMutation,
        private readonly UserRepository $userRepository,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct();
        $this->connection = $this->em->getConnection();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:migrate_project_admin_to_organization')
            ->setDescription(description: 'A command to migrate existing user with ROLE_PROJECT_ADMIN to an organization.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $users = $this->userRepository->findByRole(role: UserRole::ROLE_PROJECT_ADMIN);
        $countUsers = \count(value: $users);

        /** * @var User $user */
        foreach ($users as $index => $user) {
            $countIndex = $index + 1;
            $output->writeln(messages: "migrating user => {$user->getUsername()} ({$countIndex}/{$countUsers})");

            $user->removeRole(UserRole::ROLE_PROJECT_ADMIN);
            $organization = $this->createOrganization(user: $user);
            $this->migrateUserInfos(user: $user, organization: $organization);
            $this->addOrganizationMember(organization: $organization, user: $user);

            try {
                $this->updateProjects(ownerId: $user->getId(), organizationId: $organization->getId());
                $this->updateQuestionnaires(ownerId: $user->getId(), organizationId: $organization->getId());
                $this->updateEvents(ownerId: $user->getId(), organizationId: $organization->getId());
                $this->updateMailingList(ownerId: $user->getId(), organizationId: $organization->getId());
                $this->updateEmailingCampaign(ownerId: $user->getId(), organizationId: $organization->getId());
                $this->updateProposalForms(ownerId: $user->getId(), organizationId: $organization->getId());
                $this->updatePosts(ownerId: $user->getId(), organizationId: $organization->getId());
            } catch (\Exception $exception) {
                $this->logger->error(message: $exception->getMessage());

                return 1;
            }
        }

        $output->writeln(messages: "Successfully migrated {$countUsers} users");

        return 0;
    }

    private function migrateUserInfos(User $user, Organization $organization): void
    {
        $biography = $user->getBiography();
        $twitterUrl = $user->getTwitterUrl();
        $facebookUrl = $user->getFacebookUrl();

        $organizationSocialNetworks = (new OrganizationSocialNetworks())->setFacebookUrl(facebookUrl: $facebookUrl)->setTwitterUrl(twitterUrl: $twitterUrl)->setOrganization($organization);
        $organization->setOrganizationSocialNetworks(organizationSocialNetworks: $organizationSocialNetworks);
        $organization->setBody(body: $biography);
    }

    private function createOrganization(User $user): Organization
    {
        $translations = [
            [
                'title' => $user->getUsername(),
                'body' => '',
                'locale' => 'fr-FR',
            ],
        ];

        $input = new Arg(rawArguments: ['translations' => $translations]);
        $organization = $this->addOrganizationMutation->__invoke(input: $input)['organization'];
        $userProfilePicture = $user->getMedia();
        $organization->setLogo($userProfilePicture);

        return $organization;
    }

    private function addOrganizationMember(Organization $organization, User $user): void
    {
        $organizationMember = (new OrganizationMember())->setOrganization(organization: $organization)->setUser(user: $user)->setRole(role: 'admin');
        $organization->addMember(member: $organizationMember);
        $this->em->persist($organizationMember);
        $this->em->flush();
    }

    private function updateProjects(string $ownerId, string $organizationId): void
    {
        $this->updateOwnerToOrga(table: 'project', ownerId: $ownerId, organizationId: $organizationId);
        $this->updateAuthorToOrga(table: 'project_author', userId: $ownerId, organizationId: $organizationId);
    }

    private function updateQuestionnaires(string $ownerId, string $organizationId): void
    {
        $this->updateOwnerToOrga(table: 'questionnaire', ownerId: $ownerId, organizationId: $organizationId);
    }

    private function updateProposalForms(string $ownerId, string $organizationId): void
    {
        $this->updateOwnerToOrga(table: 'proposal_form', ownerId: $ownerId, organizationId: $organizationId);
    }

    private function updateEvents(string $ownerId, string $organizationId): void
    {
        $this->updateOwnerToOrga(table: 'event', ownerId: $ownerId, organizationId: $organizationId);
    }

    private function updateMailingList(string $ownerId, string $organizationId): void
    {
        $this->updateOwnerToOrga(table: 'mailing_list', ownerId: $ownerId, organizationId: $organizationId);
    }

    private function updateEmailingCampaign(string $ownerId, string $organizationId): void
    {
        $this->updateOwnerToOrga(table: 'emailing_campaign', ownerId: $ownerId, organizationId: $organizationId);
    }

    private function updatePosts(string $ownerId, string $organizationId): void
    {
        $this->updateOwnerToOrga(table: 'blog_post', ownerId: $ownerId, organizationId: $organizationId);
        $this->updateAuthorToOrga(table: 'blog_post_authors', userId: $ownerId, organizationId: $organizationId);
    }

    private function updateOwnerToOrga(string $table, string $ownerId, string $organizationId): void
    {
        $authorizedTables = ['project', 'questionnaire', 'proposal_form', 'blog_post', 'event', 'mailing_list', 'emailing_campaign'];

        if (!\in_array(needle: $table, haystack: $authorizedTables)) {
            $authorizedTablesString = implode(separator: '/', array: $authorizedTables);

            throw new \Exception(message: "table {$table} does not belong to authorized tables {$authorizedTablesString}");
        }

        $sql = "UPDATE {$table} SET owner_id = null, organizationOwner_id = :organizationId WHERE owner_id = :ownerId";
        $stmt = $this->connection->prepare(sql: $sql);
        $stmt->executeStatement(params: [
            'ownerId' => $ownerId,
            'organizationId' => $organizationId,
        ]);
    }

    private function updateAuthorToOrga(string $table, string $userId, string $organizationId): void
    {
        $authorizedTables = ['blog_post_authors', 'project_author'];

        if (!\in_array(needle: $table, haystack: $authorizedTables)) {
            $authorizedTablesString = implode(separator: '/', array: $authorizedTables);

            throw new \Exception(message: "table {$table} does not belong to authorized tables {$authorizedTablesString}");
        }

        $sql = "UPDATE {$table} SET user_id = null, organization_id = :organizationId WHERE user_id = :userId";
        $stmt1 = $this->connection->prepare(sql: $sql);
        $stmt1->executeStatement(params: [
            'userId' => $userId,
            'organizationId' => $organizationId,
        ]);
    }
}
