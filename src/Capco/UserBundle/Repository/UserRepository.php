<?php

namespace Capco\UserBundle\Repository;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgumentVote;
use Capco\AppBundle\Entity\Debate\DebateArgumentVote;
use Capco\AppBundle\Entity\Debate\DebateVote;
use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProjectAuthor;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\PublicApiToken;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributorsRole;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Mailer\Enum\RecipientType;
use Capco\AppBundle\Service\MailChimpClient;
use Capco\AppBundle\Traits\LocaleRepositoryTrait;
use Capco\AppBundle\Utils\Canonicalizer;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\ResultSetMappingBuilder;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Log\LoggerInterface;

/**
 * @method null|User find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|User findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method User[] findAll()
 *
 * @phpstan-method User[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends EntityRepository
{
    use LocaleRepositoryTrait;

    private LoggerInterface $logger;

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    public function findConfirmedByPhone(string $phone, ?User $excludedUser = null): ?User
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->where(predicates: 'u.phone = :phone')
            ->andWhere('u.phoneConfirmed = true')
            ->andWhere('u.confirmationToken IS NULL')
            ->setParameter(key: 'phone', value: $phone)
            ->orderBy(sort: 'u.createdAt', order: 'ASC')
            ->addOrderBy(sort: 'u.id', order: 'ASC')
            ->setMaxResults(maxResults: 1)
        ;

        if ($excludedUser instanceof User) {
            $qb
                ->andWhere('u != :excludedUser')
                ->setParameter(key: 'excludedUser', value: $excludedUser)
            ;
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findFacebookUsers(): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->where(predicates: 'u.facebook_id IS NOT NULL')
            ->getQuery()
            ->getResult()
        ;
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->addSelect('media', 'userType')
            ->leftJoin(join: 'u.media', alias: 'media')
            ->leftJoin(join: 'u.userType', alias: 'userType')
            ->where(predicates: 'u.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public function hydrateFromIdsOrdered(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->addSelect('media', 'userType')
            ->leftJoin(join: 'u.media', alias: 'media')
            ->leftJoin(join: 'u.userType', alias: 'userType')
            ->addOrderBy(sort: 'FIELD(u.id, :ids)')
            ->where(predicates: 'u.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findAuthorsByProjectId(string $projectId)
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->innerJoin(join: ProjectAuthor::class, alias: 'pa', conditionType: Expr\Join::WITH, condition: 'u.id = pa.user')
            ->where(predicates: 'pa.project = :id')
            ->setParameter(key: 'id', value: $projectId)
            ->orderBy(sort: 'u.createdAt')
            ->getQuery()
        ;

        return $qb->getResult();
    }

    public function findUserByPublicApiKey(string $apiKey): ?User
    {
        return $this->createQueryBuilder(alias: 'u')
            ->innerJoin(join: PublicApiToken::class, alias: 't', conditionType: Expr\Join::WITH, condition: 't.user = u.id')
            ->where(predicates: 't.value = :apiKey')
            ->setParameter(key: 'apiKey', value: $apiKey)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function countUsersInGroup(
        Group $group,
        ?bool $consentInternalCommunication = null,
        bool $emailConfirmed = true
    ): int {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->select(select: 'COUNT(u.id)')
            ->innerJoin(join: 'u.userGroups', alias: 'ug')
            ->andWhere('ug.group = :group')
            ->setParameter(key: 'group', value: $group)
        ;
        if (null !== $consentInternalCommunication) {
            $qb->andWhere(
                'u.consentInternalCommunication = :consentInternalCommunication'
            )->setParameter(key: 'consentInternalCommunication', value: $consentInternalCommunication);
        }
        if ($emailConfirmed) {
            $qb->andWhere('u.confirmationToken IS NULL');
        } else {
            $qb->andWhere('u.confirmationToken <> NULL');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getUsersInGroup(
        Group $group,
        int $offset = 0,
        int $limit = 1000,
        ?bool $consentInternalCommunication = null,
        bool $emailConfirmed = true
    ): array {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->innerJoin(join: 'u.userGroups', alias: 'ug')
            ->andWhere('ug.group = :group')
            ->setParameter(key: 'group', value: $group)
        ;
        if (null !== $consentInternalCommunication) {
            $qb->andWhere(
                'u.consentInternalCommunication = :consentInternalCommunication'
            )->setParameter(key: 'consentInternalCommunication', value: $consentInternalCommunication);
        }
        if ($emailConfirmed) {
            $qb->andWhere('u.confirmationToken IS NULL');
        } else {
            $qb->andWhere('u.confirmationToken <> NULL');
        }
        $qb->setFirstResult(firstResult: $offset)->setMaxResults(maxResults: $limit);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<int, array<string, ?string>>
     *
     * @throws Exception
     */
    public function getRecipientDataByGroup(EmailingCampaign $emailingCampaign, ?int $limit = 1000): array
    {
        $sql
            = 'SELECT u.id, u.username, u.email, u.locale, null as token, :userType as type
            FROM fos_user u
            INNER JOIN user_in_group ug ON ug.user_id = u.id
            LEFT JOIN emailing_campaign_user ecu ON ecu.emailing_campaign_id = :emailingCampaign AND ecu.user_id = u.id
            WHERE u.email IS NOT NULL
            AND u.consent_internal_communication = 1
            AND u.confirmation_token IS NULL
            AND ug.group_id = :groupId
            AND ecu.id IS NULL';

        if (null !== $limit && $limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }

        return $this->getEntityManager()->getConnection()->fetchAllAssociative(query: $sql, params: [
            'emailingCampaign' => $emailingCampaign->getId(),
            'groupId' => $emailingCampaign->getEmailingGroup()->getId(),
            'userType' => RecipientType::User->value,
        ]);
    }

    /**
     * @param string[] $userIds
     *
     * @return User[]
     */
    public function findUsersNotInGroup(array $userIds, string $groupId): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->leftJoin(join: 'u.userGroups', alias: 'uig', conditionType: Expr\Join::WITH, condition: 'uig.group = :groupId')
            ->where(predicates: 'u.id IN (:userIds)')
            ->andWhere('uig.group IS NULL')
            ->setParameters(parameters: [
                'userIds' => $userIds,
                'groupId' => $groupId,
            ])
        ;

        return $qb->getQuery()->getResult();
    }

    public function getRegisteredNotConfirmedByEmailCount(): int
    {
        // TODO why do we need DISTINCT ?
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->select(select: 'count(DISTINCT u.id)');
        $qb->andWhere('u.confirmationToken IS NOT NULL');

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function getRegisteredContributorCount(): int
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        $qbOpinion = $this->createQueryBuilder(alias: 'userOpinion');
        $qbOpinion
            ->select(select: 'userOpinion.id')
            ->innerJoin(join: 'userOpinion.opinions', alias: 'opinion', conditionType: 'WITH', condition: 'opinion.published = true')
        ;

        $qbSource = $this->createQueryBuilder(alias: 'userSource');
        $qbSource
            ->select(select: 'userSource.id')
            ->innerJoin(join: 'userSource.sources', alias: 'source', conditionType: 'WITH', condition: 'source.published = true')
        ;

        $qbComment = $this->createQueryBuilder(alias: 'userComment');
        $qbComment
            ->select(select: 'userComment.id')
            ->innerJoin(join: 'userComment.comments', alias: 'comment', conditionType: 'WITH', condition: 'comment.published = true')
        ;

        $qbVote = $this->createQueryBuilder(alias: 'userVote');
        $qbVote
            ->select(select: 'userVote.id')
            ->innerJoin(join: 'userVote.votes', alias: 'vote', conditionType: 'WITH', condition: 'vote.published = true')
        ;

        $qbArgument = $this->createQueryBuilder(alias: 'userArgument');
        $qbArgument
            ->select(select: 'userArgument.id')
            ->innerJoin(join: 'userArgument.arguments', alias: 'argument', conditionType: 'WITH', condition: 'argument.published = true')
        ;

        $qbOpinionVersions = $this->createQueryBuilder(alias: 'userOpinionVersions');
        $qbOpinionVersions
            ->select(select: 'userOpinionVersions.id')
            ->innerJoin(
                join: 'userOpinionVersions.opinionVersions',
                alias: 'version',
                conditionType: 'WITH',
                condition: 'version.published = true'
            )
        ;

        $qbProposal = $this->createQueryBuilder(alias: 'userProposal');
        $qbProposal
            ->select(select: 'userProposal.id')
            ->innerJoin(
                join: 'userProposal.proposals',
                alias: 'proposal',
                conditionType: 'WITH',
                condition: 'proposal.published = true AND proposal.draft = false'
            )
        ;

        $qbReply = $this->createQueryBuilder(alias: 'userReply');
        $qbReply
            ->select(select: 'userReply.id')
            ->innerJoin(join: 'userReply.replies', alias: 'reply', conditionType: 'WITH', condition: 'reply.published = true')
        ;

        $qb->select(select: 'count(DISTINCT u.id)')
            ->orWhere($qb->expr()->in(x: 'u.id', y: $qbReply->getDQL()))
            ->orWhere($qb->expr()->in(x: 'u.id', y: $qbOpinion->getDQL()))
            ->orWhere($qb->expr()->in(x: 'u.id', y: $qbArgument->getDQL()))
            ->orWhere($qb->expr()->in(x: 'u.id', y: $qbProposal->getDQL()))
            ->orWhere($qb->expr()->in(x: 'u.id', y: $qbOpinionVersions->getDQL()))
            ->orWhere($qb->expr()->in(x: 'u.id', y: $qbVote->getDQL()))
            ->orWhere($qb->expr()->in(x: 'u.id', y: $qbComment->getDQL()))
            ->orWhere($qb->expr()->in(x: 'u.id', y: $qbSource->getDQL()))
        ;

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function countConfirmedUsersWithoutVoteInDebate(Debate $debate): int
    {
        return $this->getEntityManager()
            ->createQuery(
                dql: 'SELECT count(u.id)
                FROM CapcoUserBundle:User u
                WHERE
                    u.confirmationToken IS NULL
                    AND u.email IS NOT NULL
                    AND u.enabled = 1
                    AND u.consentInternalCommunication = 1
                    AND 0 = (
                        SELECT count(distinct v.id)
                        FROM CapcoAppBundle:Debate\DebateVote v
                        WHERE
                            v.user = u
                            AND v.debate= :debate
                    )
                '
            )
            ->setParameter(key: 'debate', value: $debate)
            ->getSingleScalarResult()
        ;
    }

    public function getConfirmedUsersWithoutVoteInDebate(
        Debate $debate,
        int $firstResult = 0,
        int $maxResult = 100
    ): array {
        return $this->getEntityManager()
            ->createQuery(
                dql: 'SELECT u
                FROM CapcoUserBundle:User u
                WHERE
                    u.confirmationToken IS NULL
                    AND u.email IS NOT NULL
                    AND u.enabled = 1
                    AND u.consentInternalCommunication = 1
                    AND 0 = (
                        SELECT count(distinct v.id)
                        FROM CapcoAppBundle:Debate\DebateVote v
                        WHERE
                            v.user = u
                            AND v.debate= :debate
                    )
                ORDER BY u.id ASC
                '
            )
            ->setFirstResult(firstResult: $firstResult)
            ->setMaxResults(maxResults: $maxResult)
            ->setParameter(key: 'debate', value: $debate)
            ->getResult()
        ;
    }

    public function findProjectSourceContributorsWithCount(Project $project): array
    {
        $em = $this->getEntityManager();
        $query = $em
            ->createQuery(
                dql: 'SELECT u.id, count(distinct s) AS sources_count
          FROM CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:Source s WITH s.author = u
          LEFT JOIN CapcoAppBundle:OpinionVersion ov WITH s.opinionVersion = ov
          LEFT JOIN CapcoAppBundle:Opinion o WITH s.opinion = o
          LEFT JOIN CapcoAppBundle:Consultation oc WITH o.consultation = oc
          LEFT JOIN CapcoAppBundle:Steps\ConsultationStep cs WITH oc.step = cs
          LEFT JOIN cs.projectAbstractStep opas
          LEFT JOIN CapcoAppBundle:Opinion ovo WITH ov.parent = ovo
          LEFT JOIN CapcoAppBundle:Consultation ovoc WITH ovo.consultation = ovoc
          LEFT JOIN CapcoAppBundle:Steps\ConsultationStep ovocs WITH ovoc.step = ovocs
          LEFT JOIN ovocs.projectAbstractStep ovopas
          WHERE s.published = 1 AND (
            (s.opinion IS NOT NULL AND o.published = 1 AND opas.project = :project)
            OR
            (s.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovopas.project = :project)
          )
          GROUP BY u.id
        '
            )
            ->setParameter(key: 'project', value: $project)
        ;

        return $query->getResult();
    }

    public function findProjectArgumentContributorsWithCount(Project $project): array
    {
        $em = $this->getEntityManager();
        $query = $em
            ->createQuery(
                dql: 'SELECT u.id, count(distinct a) AS arguments_count
          from CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:Argument a WITH a.author = u
          LEFT JOIN CapcoAppBundle:OpinionVersion ov WITH a.opinionVersion = ov
          LEFT JOIN CapcoAppBundle:Opinion o WITH a.opinion = o
          LEFT JOIN CapcoAppBundle:Consultation oc WITH o.consultation = oc
          LEFT JOIN CapcoAppBundle:Steps\ConsultationStep cs WITH oc.step = cs
          LEFT JOIN cs.projectAbstractStep opas
          LEFT JOIN CapcoAppBundle:Opinion ovo WITH ov.parent = ovo
          LEFT JOIN CapcoAppBundle:Consultation ovoc WITH ovo.consultation = ovoc
          LEFT JOIN CapcoAppBundle:Steps\ConsultationStep ovocs WITH ovoc.step = ovocs
          LEFT JOIN ovocs.projectAbstractStep ovopas
          WHERE a.published = 1 AND (
            (a.opinion IS NOT NULL AND o.published = 1 AND opas.project = :project)
            OR
            (a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovopas.project = :project)
          )
          GROUP BY u.id
        '
            )
            ->setParameter(key: 'project', value: $project)
        ;

        return $query->getResult();
    }

    public function findOneByEmail(string $email): ?User
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->andWhere('u.email = :email')->setParameter(key: 'email', value: $email);

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findOneByCanonicalEmail(string $email): ?User
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->andWhere('u.emailCanonical = :email')->setParameter(key: 'email', value: Canonicalizer::canonicalizeString(string: $email));

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findOneByOpenIdSID(string $openIdSID): ?User
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->andWhere('u.openIdSessionsId LIKE :openIdSessionsId')->setParameter(
            key: 'openIdSessionsId',
            value: '%' . $openIdSID . '%'
        );

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findUserByNewEmailConfirmationToken(string $token)
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->andWhere('u.newEmailConfirmationToken = :token')->setParameter(key: 'token', value: $token);

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findProjectOpinionContributorsWithCount(Project $project): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct opinions) AS opinions_count')
            ->leftJoin(join: 'u.opinions', alias: 'opinions', conditionType: 'WITH', condition: 'opinions.published = 1')
            ->leftJoin(join: 'opinions.consultation', alias: 'consultation')
            ->leftJoin(join: 'consultation.step', alias: 'step', conditionType: 'WITH', condition: 'step.isEnabled = 1')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'cas')
            ->where(predicates: 'cas.project = :project')
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'project', value: $project)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findProjectProposalContributorsWithCount(Project $project): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct proposals) AS proposals_count')
            ->leftJoin(join: 'u.proposals', alias: 'proposals', conditionType: 'WITH', condition: 'proposals.published = 1')
            ->leftJoin(join: 'proposals.proposalForm', alias: 'proposalForm')
            ->leftJoin(join: 'proposalForm.step', alias: 'step', conditionType: 'WITH', condition: 'step.isEnabled = 1')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'pas')
            ->where(predicates: 'pas.project = :project')
            ->andWhere('proposals.draft = 0')
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'project', value: $project)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findProjectReplyContributorsWithCount(
        Project $project,
        $excludePrivate = false
    ): array {
        $replyWith = $excludePrivate
            ? '(replies.published = 1 AND replies.private = 0)'
            : 'replies.published = 1';
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct replies) AS replies_count')
            ->leftJoin(join: 'u.replies', alias: 'replies', conditionType: 'WITH', condition: $replyWith)
            ->leftJoin(join: 'replies.questionnaire', alias: 'questionnaire')
            ->leftJoin(join: 'questionnaire.step', alias: 'step', conditionType: 'WITH', condition: 'step.isEnabled = 1')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'pas')
            ->where(predicates: 'pas.project = :project')
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'project', value: $project)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findProjectVersionContributorsWithCount(Project $project): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct versions) AS versions_count')
            ->leftJoin(join: 'u.opinionVersions', alias: 'versions', conditionType: 'WITH', condition: 'versions.published = 1')
            ->leftJoin(join: 'versions.parent', alias: 'opinions', conditionType: 'WITH', condition: 'opinions.published = 1')
            ->leftJoin(join: 'opinions.consultation', alias: 'consultation')
            ->leftJoin(join: 'consultation.step', alias: 'step', conditionType: 'WITH', condition: 'step.isEnabled = 1')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'cas')
            ->where(predicates: 'cas.project = :project')
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'project', value: $project)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findProjectOpinionVotersWithCount(Project $project): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct opinions_votes) AS opinions_votes_count')
            ->leftJoin(
                join: 'CapcoAppBundle:OpinionVote',
                alias: 'opinions_votes',
                conditionType: 'WITH',
                condition: 'opinions_votes.user = u AND opinions_votes.published = 1'
            )
            ->leftJoin(
                join: 'opinions_votes.opinion',
                alias: 'opinions_votes_opinion',
                conditionType: 'WITH',
                condition: 'opinions_votes_opinion.published = 1'
            )
            ->leftJoin(join: 'opinions_votes_opinion.consultation', alias: 'opinions_votes_opinion_consultation')
            ->leftJoin(
                join: 'opinions_votes_opinion_consultation.step',
                alias: 'opinions_votes_opinion_consultation_step',
                conditionType: 'WITH',
                condition: 'opinions_votes_opinion_consultation_step.isEnabled = 1'
            )
            ->leftJoin(join: 'opinions_votes_opinion_consultation_step.projectAbstractStep', alias: 'cas')
            ->where(predicates: 'cas.project = :project')
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'project', value: $project)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findProjectVersionVotersWithCount(Project $project): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct versions_votes) AS versions_votes_count')
            ->leftJoin(
                join: 'CapcoAppBundle:OpinionVersionVote',
                alias: 'versions_votes',
                conditionType: 'WITH',
                condition: 'versions_votes.user = u AND versions_votes.published = 1'
            )
            ->leftJoin(
                join: 'versions_votes.opinionVersion',
                alias: 'versions_votes_version',
                conditionType: 'WITH',
                condition: 'versions_votes_version.published = 1'
            )
            ->leftJoin(
                join: 'versions_votes_version.parent',
                alias: 'versions_votes_version_parent',
                conditionType: 'WITH',
                condition: 'versions_votes_version_parent.published = 1'
            )
            ->leftJoin(
                join: 'versions_votes_version_parent.consultation',
                alias: 'versions_votes_version_parent_consultation'
            )
            ->leftJoin(
                join: 'versions_votes_version_parent_consultation.step',
                alias: 'versions_votes_version_parent_consultation_step',
                conditionType: 'WITH',
                condition: 'versions_votes_version_parent_consultation_step.isEnabled = 1'
            )
            ->leftJoin(join: 'versions_votes_version_parent_consultation_step.projectAbstractStep', alias: 'cas')
            ->where(predicates: 'cas.project = :project')
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'project', value: $project)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findProjectArgumentVotersWithCount(Project $project): array
    {
        $em = $this->getEntityManager();
        $query = $em
            ->createQuery(
                dql: 'SELECT u.id, count(distinct av) AS arguments_votes_count
          FROM CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:ArgumentVote av WITH av.user = u
          LEFT JOIN CapcoAppBundle:Argument a WITH av.argument = a
          LEFT JOIN CapcoAppBundle:OpinionVersion ov WITH a.opinionVersion = ov
          LEFT JOIN CapcoAppBundle:Opinion o WITH a.opinion = o
          LEFT JOIN CapcoAppBundle:Consultation oc WITH o.consultation = oc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ocs WITH oc.step = :project
          LEFT JOIN CapcoAppBundle:Opinion ovo WITH ov.parent = ovo
          LEFT JOIN CapcoAppBundle:Consultation ovoc WITH ovo.consultation = ovoc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ovocs WITH ovoc.step = :project
          WHERE av.user = u AND a.published = 1 AND (
            (a.opinion IS NOT NULL AND o.published = 1)
            OR
            (a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1)
          )
          GROUP BY av.user'
            )
            ->setParameter(key: 'project', value: $project)
        ;

        return $query->getResult();
    }

    public function findProjectSourceVotersWithCount(Project $project): array
    {
        $em = $this->getEntityManager();
        $query = $em
            ->createQuery(
                dql: 'SELECT u.id, count(distinct sv) AS sources_votes_count
          FROM CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:SourceVote sv WITH sv.user = u
          LEFT JOIN CapcoAppBundle:Source s WITH sv.source = s
          LEFT JOIN CapcoAppBundle:OpinionVersion ov WITH s.opinionVersion = ov
          LEFT JOIN CapcoAppBundle:Opinion o WITH s.opinion = o
          LEFT JOIN CapcoAppBundle:Consultation oc WITH o.consultation = oc
          LEFT JOIN CapcoAppBundle:Steps\ConsultationStep ocs WITH oc.step = ocs
          LEFT JOIN CapcoAppBundle:Opinion ovo WITH ov.parent = ovo
          LEFT JOIN CapcoAppBundle:Consultation ovoc WITH ovo.consultation = ovoc
          LEFT JOIN CapcoAppBundle:Steps\ConsultationStep ovocs WITH ovoc.step = ovocs
          WHERE sv.user = u AND s.published = 1 AND (
            (s.opinion IS NOT NULL AND o.published = 1 AND oc.step = :project)
            OR
            (s.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1 AND ovoc.step = :project)
          )
          GROUP BY sv.user
        '
            )
            ->setParameter(key: 'project', value: $project)
        ;

        return $query->getResult();
    }

    public function findProjectProposalVotersWithCount(
        Project $project,
        $excludePrivate = false
    ): array {
        $em = $this->getEntityManager();
        $voteWith = $excludePrivate ? '(pv.user = u AND pv.private = 0)' : 'pv.user = u';
        $rawQuery
            = 'SELECT u.id, count(distinct pv) AS proposals_votes_count
          from CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:ProposalSelectionVote pv WITH '
            . $voteWith
            . '
          LEFT JOIN CapcoAppBundle:Proposal p WITH pv.proposal = p
          LEFT JOIN pv.selectionStep s
          LEFT JOIN s.projectAbstractStep pas
          WHERE pv.user = u AND p.published = 1 AND pas.project = :project
          GROUP BY pv.user
        ';
        $query = $em->createQuery(dql: $rawQuery)->setParameter(key: 'project', value: $project);

        return $query->getResult();
    }

    public function findWithMediaByIds($ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->addSelect(select: 'm')
            ->leftJoin(join: 'u.media', alias: 'm')
            ->where(predicates: 'u.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    public function getPublishedWith($type = null, $from = null, $to = null): array
    {
        $qb = $this->getIsEnabledQueryBuilder();

        if ($type) {
            $qb->andWhere('u.userType = :type')->setParameter(key: 'type', value: $type);
        }

        if ($from) {
            $qb->andWhere('u.createdAt >= :from')->setParameter(key: 'from', value: $from);
        }

        if ($to) {
            $qb->andWhere('u.createdAt <= :to')->setParameter(key: 'to', value: $to);
        }

        return $qb->getQuery()->getResult();
    }

    public function findConsultationStepSourceContributorsWithCount(ConsultationStep $step, bool $hasOnlyUsersConfirmed = false): array
    {
        $em = $this->getEntityManager();
        $hasUsersConfirmed = $hasOnlyUsersConfirmed ? 'AND u.confirmationToken IS NULL' : '';
        $dql = sprintf(
            'SELECT u.id, count(distinct s) AS sources_count
          from CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:Source s WITH s.author = u
          LEFT JOIN CapcoAppBundle:OpinionVersion ov WITH s.opinionVersion = ov
          LEFT JOIN CapcoAppBundle:Opinion o WITH s.opinion = o
          LEFT JOIN CapcoAppBundle:Consultation oc WITH o.consultation = oc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ocs WITH oc.step = :step
          LEFT JOIN CapcoAppBundle:Opinion ovo WITH ov.parent = ovo
          LEFT JOIN CapcoAppBundle:Consultation ovoc WITH ovo.consultation = ovoc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ovocs WITH ovoc.step = :step
          WHERE s.published = 1 AND (
            (s.opinion IS NOT NULL AND o.published = 1)
            OR
            (s.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1)
          )
          %s
          GROUP BY u.id',
            $hasUsersConfirmed
        );
        $query = $em
            ->createQuery(dql: $dql)
            ->setParameter(key: 'step', value: $step)
        ;

        return $query->getResult();
    }

    public function findConsultationStepArgumentContributorsWithCount(ConsultationStep $step, bool $hasOnlyUsersConfirmed = false): array
    {
        $em = $this->getEntityManager();
        $hasUsersConfirmed = $hasOnlyUsersConfirmed ? 'AND u.confirmationToken IS NULL' : '';
        $dql = sprintf(
            'SELECT u.id, count(distinct a) AS arguments_count
          FROM CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:Argument a WITH a.author = u
          LEFT JOIN CapcoAppBundle:OpinionVersion ov WITH a.opinionVersion = ov
          LEFT JOIN CapcoAppBundle:Opinion o WITH a.opinion = o
          LEFT JOIN CapcoAppBundle:Consultation oc WITH o.consultation = oc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ocs WITH oc.step = :step
          LEFT JOIN CapcoAppBundle:Opinion ovo WITH ov.parent = ovo
          LEFT JOIN CapcoAppBundle:Consultation ovoc WITH ovo.consultation = ovoc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ovocs WITH ovoc.step = :step
          WHERE a.published = 1 AND (
            (a.opinion IS NOT NULL AND o.published = 1)
            OR
            (a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1)
          )
          %s
          GROUP BY u.id',
            $hasUsersConfirmed
        );
        $query = $em
            ->createQuery(dql: $dql)
            ->setParameter(key: 'step', value: $step)
        ;

        return $query->getResult();
    }

    public function findConsultationStepOpinionContributorsWithCount(ConsultationStep $step, bool $hasOnlyUsersConfirmed = false): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct opinions) AS opinions_count')
            ->leftJoin(join: 'u.opinions', alias: 'opinions', conditionType: 'WITH', condition: 'opinions.published = 1')
            ->innerJoin(
                join: 'opinions.consultation',
                alias: 'consultation',
                conditionType: 'WITH',
                condition: 'consultation.step = :step'
            )
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($hasOnlyUsersConfirmed) {
            $qb->andWhere('u.confirmationToken IS NULL');
        }

        return $qb->getQuery()->getResult();
    }

    public function findCollectStepProposalContributorsWithCount(CollectStep $step): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct proposals) AS proposals_count')
            ->leftJoin(
                join: 'u.proposals',
                alias: 'proposals',
                conditionType: 'WITH',
                condition: 'proposals.draft = 0 AND proposals.trashedAt IS NULL AND proposals.deletedAt IS NULL AND proposals.published = 1'
            )
            ->leftJoin(join: 'proposals.proposalForm', alias: 'proposalForm')
            ->where(predicates: 'proposalForm.step = :step')
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'step', value: $step)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findQuestionnaireStepReplyContributorsWithCount(QuestionnaireStep $step): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct replies) AS replies_count')
            ->leftJoin(join: 'u.replies', alias: 'replies', conditionType: 'WITH', condition: 'replies.published = 1')
            ->leftJoin(join: 'replies.questionnaire', alias: 'questionnaire')
            ->where(predicates: 'questionnaire.step = :step')
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'step', value: $step)
        ;

        return $qb->getQuery()->getResult();
    }

    public function findConsultationStepVersionContributorsWithCount(ConsultationStep $step, bool $hasOnlyUsersConfirmed = false): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct versions) AS versions_count')
            ->leftJoin(join: 'u.opinionVersions', alias: 'versions', conditionType: 'WITH', condition: 'versions.published = 1')
            ->leftJoin(join: 'versions.parent', alias: 'opinions', conditionType: 'WITH', condition: 'opinions.published = 1')
            ->innerJoin(
                join: 'opinions.consultation',
                alias: 'consultation',
                conditionType: 'WITH',
                condition: 'consultation.step = :step'
            )
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($hasOnlyUsersConfirmed) {
            $qb->andWhere('u.confirmationToken IS NULL');
        }

        return $qb->getQuery()->getResult();
    }

    public function findConsultationStepOpinionVotersWithCount(ConsultationStep $step, bool $hasOnlyUsersConfirmed = false): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct opinions_votes) AS opinions_votes_count')
            ->leftJoin(
                join: 'CapcoAppBundle:OpinionVote',
                alias: 'opinions_votes',
                conditionType: 'WITH',
                condition: 'opinions_votes.user = u AND opinions_votes.published = 1'
            )
            ->leftJoin(
                join: 'opinions_votes.opinion',
                alias: 'opinions_votes_opinion',
                conditionType: 'WITH',
                condition: 'opinions_votes_opinion.published = 1'
            )
            ->leftJoin(join: 'opinions_votes_opinion.consultation', alias: 'opinions_votes_opinion_consultation')
            ->innerJoin(
                join: 'opinions_votes_opinion_consultation.step',
                alias: 'opinions_votes_opinion_consultation_step',
                conditionType: 'WITH',
                condition: 'opinions_votes_opinion_consultation.step = :step'
            )
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($hasOnlyUsersConfirmed) {
            $qb->andWhere('u.confirmationToken IS NULL');
        }

        return $qb->getQuery()->getResult();
    }

    public function findConsultationStepVersionVotersWithCount(ConsultationStep $step, bool $hasOnlyUsersConfirmed = false): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select('u.id', 'count(distinct versions_votes) AS versions_votes_count')
            ->leftJoin(
                join: 'CapcoAppBundle:OpinionVersionVote',
                alias: 'versions_votes',
                conditionType: 'WITH',
                condition: 'versions_votes.user = u AND versions_votes.published = 1'
            )
            ->leftJoin(
                join: 'versions_votes.opinionVersion',
                alias: 'versions_votes_version',
                conditionType: 'WITH',
                condition: 'versions_votes_version.published = 1'
            )
            ->leftJoin(
                join: 'versions_votes_version.parent',
                alias: 'versions_votes_version_parent',
                conditionType: 'WITH',
                condition: 'versions_votes_version_parent.published = 1'
            )
            ->leftJoin(
                join: 'versions_votes_version_parent.consultation',
                alias: 'versions_votes_version_parent_consultation'
            )
            ->innerJoin(
                join: 'versions_votes_version_parent_consultation.step',
                alias: 'versions_votes_version_parent_consultation_step',
                conditionType: 'WITH',
                condition: 'versions_votes_version_parent_consultation.step = :step'
            )
            ->groupBy(groupBy: 'u.id')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($hasOnlyUsersConfirmed) {
            $qb->andWhere('u.confirmationToken IS NULL');
        }

        return $qb->getQuery()->getResult();
    }

    public function findConsultationStepArgumentVotersWithCount(ConsultationStep $step, bool $hasOnlyUsersConfirmed = false): array
    {
        $hasUsersConfirmed = $hasOnlyUsersConfirmed ? 'AND u.confirmationToken IS NULL' : '';
        $em = $this->getEntityManager();
        $dql = sprintf(
            'SELECT u.id, count(distinct av) AS arguments_votes_count
          from CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:ArgumentVote av WITH av.user = u
          LEFT JOIN CapcoAppBundle:Argument a WITH av.argument = a
          LEFT JOIN CapcoAppBundle:OpinionVersion ov WITH a.opinionVersion = ov
          LEFT JOIN CapcoAppBundle:Opinion o WITH a.opinion = o
          LEFT JOIN CapcoAppBundle:Consultation oc WITH o.consultation = oc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ocs WITH oc.step = :step
          LEFT JOIN CapcoAppBundle:Opinion ovo WITH ov.parent = ovo
          LEFT JOIN CapcoAppBundle:Consultation ovoc WITH ovo.consultation = ovoc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ovocs WITH ovoc.step = :step
          WHERE av.user = u AND a.published = 1 AND (
            (a.opinion IS NOT NULL AND o.published = 1)
            OR
            (a.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1)
          )
          %s
          GROUP BY av.user',
            $hasUsersConfirmed
        );
        $query = $em
            ->createQuery(dql: $dql)
            ->setParameter(key: 'step', value: $step)
        ;

        return $query->getResult();
    }

    public function findConsultationStepSourceVotersWithCount(ConsultationStep $step, bool $hasOnlyUsersConfirmed = false): array
    {
        $em = $this->getEntityManager();
        $hasUsersConfirmed = $hasOnlyUsersConfirmed ? 'AND u.confirmationToken IS NULL' : '';
        $dql = sprintf(
            'SELECT u.id, count(distinct sv) AS sources_votes_count
          from CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:SourceVote sv WITH sv.user = u
          LEFT JOIN CapcoAppBundle:Source s WITH sv.source = s
          LEFT JOIN CapcoAppBundle:OpinionVersion ov WITH s.opinionVersion = ov
          LEFT JOIN CapcoAppBundle:Opinion o WITH s.opinion = o
          LEFT JOIN CapcoAppBundle:Consultation oc WITH o.consultation = oc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ocs WITH oc.step = :step
          LEFT JOIN CapcoAppBundle:Opinion ovo WITH ov.parent = ovo
          LEFT JOIN CapcoAppBundle:Consultation ovoc WITH ovo.consultation = ovoc
          INNER JOIN CapcoAppBundle:Steps\ConsultationStep ovocs WITH ovoc.step = :step
          WHERE sv.user = u AND s.published = 1 AND (
            (s.opinion IS NOT NULL AND o.published = 1)
            OR
            (s.opinionVersion IS NOT NULL AND ov.published = 1 AND ovo.published = 1)
          )
          %s
          GROUP BY sv.user',
            $hasUsersConfirmed
        );
        $query = $em
            ->createQuery(dql: $dql)
            ->setParameter(key: 'step', value: $step)
        ;

        return $query->getResult();
    }

    public function findSelectionStepProposalVotersWithCount(SelectionStep $step): array
    {
        $em = $this->getEntityManager();
        $query = $em
            ->createQuery(
                dql: 'SELECT u.id, count(distinct pv) AS proposals_votes_count
          FROM CapcoUserBundle:User u
          LEFT JOIN CapcoAppBundle:ProposalSelectionVote pv WITH (pv.user = u AND pv.selectionStep = :step)
          LEFT JOIN CapcoAppBundle:Proposal p WITH pv.proposal = p
          WHERE pv.user = u AND pv.published = 1 AND p.draft = 0 AND p.published = 1
          GROUP BY pv.user
        '
            )
            ->setParameter(key: 'step', value: $step)
        ;

        return $query->getResult();
    }

    public function findUsersFollowingAProposal(
        Proposal $proposal,
        $first = 0,
        $offset = 100
    ): Paginator {
        $query = $this->createQueryBuilder(alias: 'u')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.proposal', alias: 'p')
            ->where(predicates: 'f.proposal = :proposal')
            ->andWhere('p.deletedAt IS NULL')
            ->setParameter(key: 'proposal', value: $proposal)
            ->setMaxResults(maxResults: $offset)
            ->setFirstResult(firstResult: $first)
            ->addOrderBy(sort: 'f.followedAt', order: 'ASC')
        ;

        return new Paginator(query: $query);
    }

    public function findUsersFollowingAnOpinion(
        Opinion $opinion,
        $first = 0,
        $offset = 100
    ): Paginator {
        $query = $this->createQueryBuilder(alias: 'u')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.opinion', alias: 'o')
            ->andWhere('f.opinion = :opinion')
            ->setParameter(key: 'opinion', value: $opinion)
            ->setMaxResults(maxResults: $offset)
            ->setFirstResult(firstResult: $first)
            ->addOrderBy(sort: 'f.followedAt', order: 'ASC')
        ;

        return new Paginator(query: $query);
    }

    public function findFollowersToExport(string $proposalId, ?string $locale = null): array
    {
        $locale = $this->getLocale(locale: $locale);
        $em = $this->getEntityManager();

        $query = $em
            ->createQueryBuilder()
            ->select(select: ['u.id, u.email, u.username, u.firstname, u.lastname, u.slug'])
            ->from(from: 'CapcoUserBundle:User', alias: 'u')
            ->addSelect(select: ' f.followedAt, utt.name AS userTypeName, p.slug AS proposalSlug')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.proposal', alias: 'p')
            ->join(join: 'u.userType', alias: 'ut')
            ->leftJoin(join: 'ut.translations', alias: 'utt')
            ->andWhere('p.id = :proposalId')
            ->andWhere('p.deletedAt IS NULL')
            ->andWhere('utt.locale = :locale')
            ->orderBy(sort: 'f.followedAt', order: 'ASC')
            ->setParameter(key: 'proposalId', value: $proposalId)
            ->setParameter(key: 'locale', value: $locale)
        ;

        return $query->getQuery()->getResult();
    }

    public function isViewerFollowingProposal(Proposal $proposal, User $viewer): bool
    {
        return $this->countFollowerForProposalAndUser(proposal: $proposal, user: $viewer) > 0;
    }

    public function isViewerFollowingOpinion(Opinion $opinion, User $viewer): bool
    {
        return $this->countFollowerForOpinionAndUser(opinion: $opinion, user: $viewer) > 0;
    }

    public function isViewerFollowingOpinionVersion(OpinionVersion $version, User $viewer): bool
    {
        return $this->countFollowerForOpinionVersionAndUser(version: $version, user: $viewer) > 0;
    }

    public function getByCriteriaOrdered(
        array $criteria,
        array $orderBy,
        $limit = 32,
        $offset = 0
    ): Paginator {
        $qb = $this->getIsEnabledQueryBuilder()->join(join: 'u.followingContributions', alias: 'f');

        if (isset($criteria['proposal'])) {
            $qb->join(join: 'f.proposal', alias: 'p')
                ->andWhere('p.deletedAt IS NULL')
                ->andWhere('p.id = :proposalId')
                ->setParameter(key: 'proposalId', value: $criteria['proposal']->getId())
            ;
        }

        if (isset($criteria['opinion'])) {
            $qb->join(join: 'f.opinion', alias: 'o')
                ->andWhere('o.id = :opinionId')
                ->setParameter(key: 'opinionId', value: $criteria['opinion']->getId())
            ;
        }

        if (isset($criteria['opinionVersion'])) {
            $qb->join(join: 'f.opinionVersion', alias: 'ov')
                ->andWhere('ov.id = :opinionVersionId')
                ->setParameter(key: 'opinionVersionId', value: $criteria['opinionVersion']->getId())
            ;
        }

        if (isset($criteria['globalDistrict'])) {
            $qb->join(join: 'f.globalDistrict', alias: 'pd')
                ->andWhere('pd.id = :globalDistrict')
                ->setParameter(key: 'globalDistrict', value: $criteria['globalDistrict']->getId())
            ;
        }

        $sortField = array_keys(array: $orderBy)[0];
        $direction = $orderBy[$sortField];

        switch ($sortField) {
            case 'NAME':
            case 'USERNAME':
                $qb->addOrderBy(sort: 'u.username', order: $direction);

                break;

            case 'RANDOM':
                $qb->addSelect(select: 'RAND() AS HIDDEN rand')->addOrderBy(sort: 'rand');

                break;

            case 'FOLLOWED_AT':
                $qb->addOrderBy(sort: 'f.followedAt', order: $direction);

                // no break
            default:
                $qb->addOrderBy(sort: 'u.username', order: $direction);

                break;
        }
        $query = $qb
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->useQueryCache(bool: true)
        ;

        return new Paginator(query: $query);
    }

    public function countFollowerForProposal(Proposal $proposal): int
    {
        $query = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.proposal', alias: 'p')
            ->andWhere('f.proposal = :proposal')
            ->andWhere('p.deletedAt IS NULL')
            ->setParameter(key: 'proposal', value: $proposal)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countFollowerForOpinion(Opinion $opinion): int
    {
        $query = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.opinion', alias: 'p')
            ->andWhere('f.opinion = :opinion')
            ->setParameter(key: 'opinion', value: $opinion)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countFollowerForOpinionVersion(OpinionVersion $opinionVersion): int
    {
        $query = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.opinionVersion', alias: 'ov')
            ->andWhere('f.opinionVersion = :opinionVersion')
            ->setParameter(key: 'opinionVersion', value: $opinionVersion)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countFollowerForProposalAndUser(Proposal $proposal, User $user): int
    {
        $query = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.proposal', alias: 'p')
            ->andWhere('p.id = :proposalId')
            ->andWhere('p.deletedAt IS NULL')
            ->andWhere('u.id = :userId')
            ->setParameter(key: 'proposalId', value: $proposal->getId())
            ->setParameter(key: 'userId', value: $user->getId())
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countFollowerForOpinionAndUser(Opinion $opinion, User $user): int
    {
        $query = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.opinion', alias: 'o')
            ->andWhere('o.id = :opinionId')
            ->andWhere('u.id = :userId')
            ->setParameter(key: 'opinionId', value: $opinion->getId())
            ->setParameter(key: 'userId', value: $user->getId())
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countFollowerForOpinionVersionAndUser(OpinionVersion $version, User $user): int
    {
        $query = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.opinionVersion', alias: 'ov')
            ->andWhere('ov.id = :versionId')
            ->andWhere('u.id = :userId')
            ->setParameter(key: 'versionId', value: $version->getId())
            ->setParameter(key: 'userId', value: $user->getId())
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function findUsersFollowingProposal()
    {
        $followerQuery = $this->getEntityManager()->getRepository(entityName: 'CapcoAppBundle:Follower');
        $followerQuery = $followerQuery->createQueryBuilder(alias: 'f2')->select(select: 'f2.user');
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'u, p, f1')
            ->join(join: 'u.followingContributions', alias: 'f1')
            ->join(join: 'f1.proposal', alias: 'p')
            ->andWhere('p.deletedAt IS NULL')
            ->andWhere('p IS NOT NULL')
        ;
        $qb->where(predicates: $qb->expr()->in(x: 'u.id', y: $followerQuery->getDQL()));

        return $qb->getQuery()->getResult();
    }

    public function countProposalsFollowed(User $user): int
    {
        $query = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(f.id)')
            ->join(join: 'u.followingContributions', alias: 'f')
            ->join(join: 'f.proposal', alias: 'p')
            ->andWhere('f.user = :user')
            ->andWhere('f.proposal IS NOT NULL')
            ->andWhere('p.deletedAt IS NULL')
            ->setParameter(key: 'user', value: $user)
        ;

        return $query->getQuery()->getSingleScalarResult();
    }

    public function foundUnconfirmedUsersInTheLast24Hours(): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->select(select: 'u.id')
            ->andWhere('u.confirmationToken IS NOT NULL')
            ->andWhere('u.createdAt < :oneDayAgo AND u.createdAt > :oneWeekAgo')
            ->andWhere('u.remindedAccountConfirmationAfter24Hours = false')
            ->setParameter(key: 'oneDayAgo', value: new \DateTime(datetime: '-1 day'))
            ->setParameter(key: 'oneWeekAgo', value: new \DateTime(datetime: '-7 day'))
        ;

        return $qb->getQuery()->getResult();
    }

    public function getUnconfirmedUsers(): array
    {
        return $this->createQueryBuilder(alias: 'u')
            ->andWhere('u.confirmationToken IS NOT NULL')
            ->getQuery()
            ->getResult()
        ;
    }

    public function countAllowedViewersForProject(Project $project): int
    {
        // TODO why do we need DISTINCT ?
        $query = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(DISTINCT u.id)')
            ->leftJoin(join: 'u.userGroups', alias: 'uG')
            ->leftJoin(join: 'uG.group', alias: 'g')
            ->leftJoin(join: 'g.projectsVisibleByTheGroup', alias: 'p')
            ->andWhere('p.id = :project')
            ->setParameter(key: 'project', value: $project->getId())
        ;

        return $query->getQuery()->getSingleScalarResult();
    }

    public function getUserFromProposalIds(array $proposalsId): array
    {
        $query = $this->createQueryBuilder(alias: 'u');

        return $query
            ->select(select: 'u AS user, p.id')
            ->leftJoin(join: 'u.proposals', alias: 'p')
            ->where(predicates: 'p.id IN (:ids)')
            ->setParameter(key: 'ids', value: $proposalsId)
            ->getQuery()
            ->getArrayResult()
        ;
    }

    public function findByRole(string $role): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->where(predicates: 'u.roles LIKE :roles')
            ->orderBy(sort: 'u.email', order: 'ASC')
            ->setParameter(key: 'roles', value: '%"' . $role . '"%')
        ;

        return $qb->getQuery()->getResult();
    }

    public function findByRoleAdminOrSuperAdmin(): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $qb->where(predicates: 'u.roles LIKE :roleAdmin OR u.roles LIKE :roleSuperAdmin')->setParameters(parameters: [
            'roleAdmin' => '%ROLE_ADMIN%',
            'roleSuperAdmin' => '%ROLE_SUPER_ADMIN%',
        ]);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return string[]
     */
    public function findByEmails(array $emails): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');
        $results = $qb
            ->select(select: 'u.email')
            ->where(predicates: 'u.email IN (:emails)')
            ->setParameter(key: 'emails', value: $emails)
            ->getQuery()
            ->getArrayResult()
        ;

        $mappedResults = [];

        foreach ($results as $key => $row) {
            $mappedResults[$key] = $row['email'];
        }

        return $mappedResults;
    }

    public function findByAccessTokenOrUsername(
        ?string $accessToken = '',
        ?string $accessId = ''
    ): ?User {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select(select: 'u')
            ->orWhere('u.franceConnectId = :accessId')
            ->orWhere('u.franceConnectAccessToken = :accessToken')
            ->orWhere('u.facebook_access_token = :accessToken')
            ->orWhere('u.facebook_id = :accessId')
            ->orWhere('u.openIdAccessToken = :accessToken')
            ->orWhere('u.openId = :accessId')
            ->orWhere('u.twitter_access_token = :accessToken')
            ->orWhere('u.twitter_id = :accessId')
            ->setParameter(key: 'accessToken', value: $accessToken)
            ->setParameter(key: 'accessId', value: $accessId)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function getAllAdmin(): array
    {
        return $this->findByRole(role: 'ROLE_ADMIN');
    }

    public function getAssignedUsersOnProposal(Proposal $proposal, string $revisedAt)
    {
        $sql = <<<'EOF'
                SELECT ps.supervisor_id AS "assignedUser" FROM proposal_supervisor ps
                LEFT JOIN fos_user fu ON ps.supervisor_id = fu.id
                WHERE proposal_id = :proposalId
                UNION
                SELECT pa.analyst_id AS "assignedUser"  FROM proposal_analyst pa
                LEFT JOIN fos_user fu2 ON pa.analyst_id = fu2.id
                WHERE proposal_id = :proposalId
                UNION
                SELECT pdm.decision_maker_id AS "assignedUser" FROM proposal_decision_maker pdm
                LEFT JOIN fos_user fu3 ON pdm.decision_maker_id = fu3.id
                WHERE proposal_id = :proposalId
                UNION
                SELECT pr.author_id AS "assignedUser" FROM proposal_revision pr
                LEFT JOIN fos_user fu4 ON pr.author_id = fu4.id
                WHERE proposal_id = :proposalId and revised_at = :revisedAt
            EOF;

        $stmt = $this->getEntityManager()
            ->getConnection()
            ->prepare(sql: $sql)
        ;
        $stmt->bindValue(param: 'proposalId', value: $proposal->getId());
        $stmt->bindValue(param: 'revisedAt', value: new \DateTime(datetime: $revisedAt), type: 'datetime');
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findDuplicatesUsers()
    {
        $sql = <<<'EOF'
                SELECT u.id AS userId, u.france_connect_id AS sso_id, u.email AS email, COUNT(u.id) AS duplicates, 'franceConnect' SSO  FROM fos_user u
                WHERE france_connect_id IS NOT NULL
                GROUP BY u.france_connect_id
                HAVING duplicates > 1
                UNION
                SELECT u.id AS userId, u.twitter_id AS sso_id, u.email AS email, COUNT(u.id) AS duplicates, 'twitter' SSO  FROM fos_user u
                WHERE twitter_id IS NOT NULL
                GROUP BY u.twitter_id
                HAVING duplicates > 1
                UNION
                SELECT u.id AS userId, u.facebook_id AS sso_id, u.email AS email, COUNT(u.id) AS duplicates, 'facebook' SSO  FROM fos_user u
                WHERE facebook_id IS NOT NULL
                GROUP BY u.facebook_id
                HAVING duplicates > 1
                UNION
                SELECT u.id AS userId, u.openid_id AS sso_id, u.email AS email, COUNT(u.id) AS duplicates, 'openId'  SSO  FROM fos_user u
                WHERE openid_id IS NOT NULL
                GROUP BY u.openid_id
                HAVING duplicates > 1
            EOF;

        $stmt = $this->getEntityManager()
            ->getConnection()
            ->prepare(sql: $sql)
        ;
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function prefixUserSSoId(string $userId, string $ssoFieldName, int $key)
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->update()
            ->set(
                key: 'u.' . $ssoFieldName,
                value: $qb->expr()->concat(x: $qb->expr()->literal(literal: "duplicate-{$key}-"), y: 'u.' . $ssoFieldName)
            )
            ->where(predicates: 'u.id = :userId')
            ->setParameter(key: 'userId', value: $userId)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findDuplicateFranceConnect(): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select(
                'u.id AS userId',
                'u.franceConnectId AS france_connect_id',
                'u.email',
                'COUNT(u.id) AS duplicates'
            )
            ->where(predicates: 'u.franceConnectId IS NOT NULL')
            ->groupBy(groupBy: 'u.franceConnectId')
            ->having(having: 'duplicates > 1')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findDuplicateFacebook(): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select('u.id AS userId', 'u.facebook_id', 'u.email', 'COUNT(u.id) AS duplicates')
            ->where(predicates: 'u.facebook_id IS NOT NULL')
            ->groupBy(groupBy: 'u.facebook_id')
            ->having(having: 'duplicates > 1')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findDuplicateTwitter(): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select('u.id AS userId', 'u.twitter_id', 'u.email', 'COUNT(u.id) AS duplicates')
            ->where(predicates: 'u.twitter_id IS NOT NULL')
            ->groupBy(groupBy: 'u.twitter_id')
            ->having(having: 'duplicates > 1')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findDuplicateOpenId(): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select(
                'u.id AS userId',
                'u.openId AS openid_id',
                'u.email',
                'COUNT(u.id) AS duplicates'
            )
            ->where(predicates: 'u.openId IS NOT NULL')
            ->groupBy(groupBy: 'u.openId')
            ->having(having: 'duplicates > 1')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findSameFranceConnectId(string $franceConnectId): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select('u.id AS userId', 'u.franceConnectId AS france_connect_id', 'u.email')
            ->where(predicates: 'u.franceConnectId = :fcId')
            ->setParameter(key: 'fcId', value: $franceConnectId)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findSameFacebookId(string $facebookId): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select('u.id AS userId', 'u.facebook_id', 'u.email')
            ->where(predicates: 'u.facebook_id = :fbId')
            ->setParameter(key: 'fbId', value: $facebookId)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findSameTwitterId(string $twitterId): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select('u.id AS userId', 'u.twitter_id', 'u.email')
            ->where(predicates: 'u.twitter_id = :twitterId')
            ->setParameter(key: 'twitterId', value: $twitterId)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findSameOpenId(string $samlId): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        return $qb
            ->select('u.id AS userId', 'u.openId AS openId_id', 'u.email')
            ->where(predicates: 'u.openId = :openId')
            ->setParameter(key: 'openId', value: $samlId)
            ->getQuery()
            ->getResult()
        ;
    }

    public function isAssignedUsersOnProposal(User $user): bool
    {
        $sql = <<<'EOF'
                SELECT ps.supervisor_id AS "assignedUser" FROM proposal_supervisor ps
                LEFT JOIN fos_user fu ON ps.supervisor_id = fu.id
                WHERE supervisor_id = :userid
                UNION
                SELECT pa.analyst_id AS "assignedUser"  FROM proposal_analyst pa
                LEFT JOIN fos_user fu2 ON pa.analyst_id = fu2.id
                WHERE analyst_id = :userid
                UNION
                SELECT pdm.decision_maker_id AS "assignedUser" FROM proposal_decision_maker pdm
                LEFT JOIN fos_user fu3 ON pdm.decision_maker_id = fu3.id
                WHERE decision_maker_id = :userid
            EOF;

        $stmt = $this->getEntityManager()
            ->getConnection()
            ->prepare(sql: $sql)
        ;
        $stmt->bindValue(param: 'userid', value: $user->getId());

        return \count(value: $stmt->executeQuery()->fetchAllAssociative()) > 0;
    }

    /**
     * @return User[]
     */
    public function getUsersInMailingList(
        MailingList $mailingList,
        bool $validEmailOnly = true,
        bool $consentInternalOnly = true,
        ?int $offset = null,
        ?int $limit = null
    ): array {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->innerJoin(
                join: 'CapcoAppBundle:MailingListUser',
                alias: 'mlu',
                conditionType: 'WITH',
                condition: 'mlu.user = u'
            )
            ->where(predicates: 'mlu.mailingList = :mailingList')
            ->orderBy(sort: 'u.createdAt')
            ->setParameter(key: 'mailingList', value: $mailingList)
        ;
        if ($validEmailOnly) {
            $qb->andWhere('u.email IS NOT NULL');
        }
        if ($consentInternalOnly) {
            $qb->andWhere('u.consentInternalCommunication = 1');
        }
        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }
        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getResult();
    }

    public function countUsersInMailingList(
        MailingList $mailingList,
        bool $validEmailOnly = true,
        bool $consentInternalOnly = true
    ): int {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->innerJoin(
                join: 'CapcoAppBundle:MailingListUser',
                alias: 'mlu',
                conditionType: 'WITH',
                condition: 'mlu.user = u'
            )
            ->where(predicates: 'mlu.mailingList = :mailingList')
            ->setParameter(key: 'mailingList', value: $mailingList)
        ;

        if ($validEmailOnly) {
            $qb->andWhere('u.email IS NOT NULL');
        }
        if ($consentInternalOnly) {
            $qb->andWhere('u.consentInternalCommunication = 1');
        }

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countPhoneConfirmedUsers(): int
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->where(predicates: 'u.phoneConfirmed = true')
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllNonAdmin(): array
    {
        $qb = $this->createQueryBuilder(alias: 'u');

        /**
         * This can be improved when php enums are implemented.
         */
        $allRoles = new \ReflectionClass(objectOrClass: UserRole::class);
        $roles = $allRoles->getConstants();

        $qb->select(select: 'u');

        foreach ($roles as $role) {
            if ('ROLE_USER' != $role) {
                $qb->andWhere('u.roles NOT LIKE :' . strtolower(string: (string) $role))->setParameter(key: strtolower(string: (string) $role), value: '%' . $role . '%');
            }
        }

        return $qb->getQuery()->getResult();
    }

    public function getQuestionnaireParticipants(Questionnaire $questionnaire, int $offset, int $limit): array
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'u')
            ->innerJoin(join: 'u.replies', alias: 'r')
            ->innerJoin(join: 'r.questionnaire', alias: 'q')
            ->leftJoin(join: 'u.userType', alias: 'ut')
            ->leftJoin(join: 'ut.translations', alias: 'utt', conditionType: 'WITH', condition: 'utt.locale = :locale')
            ->where(predicates: 'q.id = :questionnaireId')
            ->andWhere('u.confirmationToken IS NULL')
            ->andWhere('r.draft = :draft')
            ->groupBy(groupBy: 'u.id')
            ->orderBy(sort: 'u.id', order: 'ASC')
            ->setParameter(key: 'questionnaireId', value: $questionnaire->getId())
            ->setParameter(key: 'locale', value: 'fr-FR')
            ->setParameter(key: 'draft', value: false)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<User>
     */
    public function getCollectParticipants(CollectStep $step, int $offset, int $limit): array
    {
        $qb = $this->createQueryBuilder(alias: 'user');
        $qb
            ->select(select: 'DISTINCT user')
            ->leftJoin(join: 'CapcoAppBundle:ProposalCollectVote', alias: 'vote', conditionType: 'WITH', condition: 'vote.user = user.id')
            ->leftJoin(join: 'user.proposals', alias: 'proposal')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'proposalForm')
            ->where(
                predicates: $qb->expr()->orX(
                    'vote.collectStep = :collectStep',
                    'proposalForm.step = :collectStep'
                )
            )
            ->andWhere('user.confirmationToken IS NULL')
            ->orderBy(sort: 'user.createdAt', order: 'ASC')
            ->addOrderBy(sort: 'user.id', order: 'ASC')
            ->setParameter(key: 'collectStep', value: $step)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $qb->getQuery()->getResult();
    }

    public function countCollectConfirmedParticipants(CollectStep $step): int
    {
        $qb = $this->createQueryBuilder(alias: 'user');
        $qb
            ->select(select: 'COUNT(DISTINCT user.id)')
            ->leftJoin(join: 'CapcoAppBundle:ProposalCollectVote', alias: 'vote', conditionType: 'WITH', condition: 'vote.user = user.id')
            ->leftJoin(join: 'user.proposals', alias: 'proposal')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'proposalForm')
            ->where(
                predicates: $qb->expr()->orX(
                    'vote.collectStep = :collectStep',
                    'proposalForm.step = :collectStep'
                )
            )
            ->andWhere('user.confirmationToken IS NULL')
            ->setParameter(key: 'collectStep', value: $step)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getDebateParticipantsCombined(Debate $debate, int $offset, int $limit): array
    {
        $userIdsFromArguments = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'DISTINCT u.id')
            ->innerJoin(join: 'u.debateArguments', alias: 'da')
            ->where(predicates: 'da.debate = :debate')
            ->andWhere('u.confirmationToken IS NULL')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getResult()
        ;

        $userIdsFromVotes = $this->createQueryBuilder(alias: 'dv')
            ->select(select: 'DISTINCT voter.id')
            ->from(from: DebateVote::class, alias: 'vote')
            ->join(join: 'vote.debate', alias: 'debate')
            ->join(join: 'vote.user', alias: 'voter')
            ->where(predicates: 'debate = :debate')
            ->andWhere('voter.confirmationToken IS NULL')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getResult()
        ;

        $combinedUserIds = array_unique(array: array_column(array: array_merge($userIdsFromArguments, $userIdsFromVotes), column_key: 'id'));

        $qbCombined = $this->createQueryBuilder(alias: 'u');
        $qbCombined
            ->where(predicates: 'u.id IN (:combinedUserIds)')
            ->setParameter(key: 'combinedUserIds', value: $combinedUserIds, type: Connection::PARAM_STR_ARRAY)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $qbCombined->getQuery()->getResult();
    }

    public function countDebateParticipantsCombined(Debate $debate): int
    {
        $userIdsFromArguments = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'DISTINCT u.id')
            ->innerJoin(join: 'u.debateArguments', alias: 'da')
            ->where(predicates: 'da.debate = :debate')
            ->andWhere('da.published = true')
            ->andWhere('da.trashedStatus IS NULL')
            ->andWhere('u.confirmationToken IS NULL')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getResult()
        ;

        $userIdsFromVotes = $this->createQueryBuilder(alias: 'dv')
            ->select(select: 'DISTINCT voter.id')
            ->from(from: DebateVote::class, alias: 'vote')
            ->join(join: 'vote.debate', alias: 'debate')
            ->join(join: 'vote.user', alias: 'voter')
            ->where(predicates: 'debate = :debate')
            ->andWhere('voter.confirmationToken IS NULL')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getResult()
        ;

        return \count(value: array_unique(array: array_column(array: array_merge($userIdsFromArguments, $userIdsFromVotes), column_key: 'id')));
    }

    public function countDebateParticipants(Debate $debate): int
    {
        $userIdsFromArguments = array_column(array: $this->createQueryBuilder(alias: 'u')
            ->select(select: 'DISTINCT u.id')
            ->innerJoin(join: 'u.debateArguments', alias: 'da')
            ->where(predicates: 'da.debate = :debate')
            ->andWhere('da.published = true')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getResult(), column_key: 'id');

        $userIdsFromDebateVotes = array_column(array: $this->createQueryBuilder(alias: 'u')
            ->select(select: 'DISTINCT voter.id')
            ->from(from: DebateVote::class, alias: 'vote')
            ->join(join: 'vote.debate', alias: 'debate')
            ->join(join: 'vote.user', alias: 'voter')
            ->where(predicates: 'debate = :debate')
            ->andWhere('vote.published = true')
            ->andWhere('(vote.isCreatedBeforeWorkflow = true OR (vote.isCreatedBeforeWorkflow = false AND vote.isAccounted = true))')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getResult(), column_key: 'id');

        $userIdsFromDebateArgumentVotes = array_column(array: $this->createQueryBuilder(alias: 'u')
            ->select(select: 'DISTINCT voter.id')
            ->from(from: DebateArgumentVote::class, alias: 'vote')
            ->join(join: 'vote.debateArgument', alias: 'argument')
            ->join(join: 'vote.user', alias: 'voter')
            ->where(predicates: 'argument.debate = :debate')
            ->andWhere('argument.published = true')
            ->andWhere('vote.published = true')
            ->andWhere('(vote.isCreatedBeforeWorkflow = true OR (vote.isCreatedBeforeWorkflow = false AND vote.isAccounted = true))')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getResult(), column_key: 'id');

        $userIdsFromDebateAnonymousArgumentVotes = array_column(array: $this->createQueryBuilder(alias: 'u')
            ->select(select: 'DISTINCT voter.id')
            ->from(from: DebateAnonymousArgumentVote::class, alias: 'vote')
            ->join(join: 'vote.debateAnonymousArgument', alias: 'argument')
            ->join(join: 'vote.user', alias: 'voter')
            ->where(predicates: 'argument.debate = :debate')
            ->andWhere('vote.published = true')
            ->andWhere('(vote.isCreatedBeforeWorkflow = true OR (vote.isCreatedBeforeWorkflow = false AND vote.isAccounted = true))')
            ->setParameter(key: 'debate', value: $debate)
            ->getQuery()
            ->getResult(), column_key: 'id');

        return \count(value: array_unique(array: array_merge(
            $userIdsFromArguments,
            $userIdsFromDebateVotes,
            $userIdsFromDebateArgumentVotes,
            $userIdsFromDebateAnonymousArgumentVotes
        )));
    }

    public function hasNewParticipantsForAQuestionnaire(Questionnaire $questionnaire, \DateTime $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->innerJoin(join: 'u.replies', alias: 'r')
            ->innerJoin(join: 'r.questionnaire', alias: 'q')
            ->where(predicates: 'q.id = :questionnaireId')
            ->andWhere('u.updatedAt > :userLastUpdateDate')
            ->orWhere('r.updatedAt > :replyLastUpdateDate')
            ->setParameter(key: 'questionnaireId', value: $questionnaire->getId())
            ->setParameter(key: 'userLastUpdateDate', value: $mostRecentFileModificationDate)
            ->setParameter(key: 'replyLastUpdateDate', value: $mostRecentFileModificationDate)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function hasNewParticipantsForACollectStep(CollectStep $collectStep, \DateTime $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'user')
            ->select(select: 'COUNT(DISTINCT user.id)')
        ;

        $qb = $this->getConfirmedParticipantsFromCollectOrSelectionStep(qb: $qb)
            ->andWhere('proposalForm.step = :step')
            ->setParameter(key: 'step', value: $collectStep)
            ->andWhere('user.confirmationToken IS NULL')
            ->andWhere('(user.updatedAt > :date OR collectVotes.createdAt > :date)')
            ->setParameter(key: 'date', value: $mostRecentFileModificationDate)
        ;

        $hasNewParticipantsForACollectStep = $qb->getQuery()->getSingleScalarResult() > 0;
        $this->logger->info(
            message: sprintf(
                'Export command: capco:export:collect:participants, checking for new participants since the last export generation %s',
                $mostRecentFileModificationDate->format(format: 'd-m-Y H:i:s')
            ),
            context: [
                'hasNewParticipantsForACollectStep' => $hasNewParticipantsForACollectStep,
                'stepSlug' => $collectStep->getSlug(),
            ]
        );

        return $hasNewParticipantsForACollectStep;
    }

    public function hasNewParticipantsForASelectionStep(SelectionStep $selectionStep, \DateTime $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'user')
            ->select(select: 'COUNT(DISTINCT user.id)')
        ;

        $qb = $this->getConfirmedParticipantsFromCollectOrSelectionStep(qb: $qb, isCollectStep: false)
            ->setParameter(key: 'step', value: $selectionStep)
            ->andWhere('user.confirmationToken IS NULL')
            ->andWhere('(user.updatedAt > :date OR selectionVotes.createdAt > :date)')
            ->setParameter(key: 'date', value: $mostRecentFileModificationDate)
        ;

        $hasNewParticipantsForASelectionStep = $qb->getQuery()->getSingleScalarResult() > 0;
        $this->logger->info(
            message: sprintf(
                'Export command: capco:export:selection:participants, checking for new participants since the last export generation %s',
                $mostRecentFileModificationDate->format(format: 'd-m-Y H:i:s')
            ),
            context: [
                'hasNewParticipantsForACollectStep' => $hasNewParticipantsForASelectionStep,
                'stepSlug' => $selectionStep->getSlug(),
            ]
        );

        return $hasNewParticipantsForASelectionStep;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasNewParticipantsForADebate(Debate $debate, \DateTime $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->innerJoin(join: 'u.debateArguments', alias: 'a')
            ->where(predicates: 'a.debate = :debate')
            ->andWhere('u.updatedAt > :lastCheck')
            ->setParameter(key: 'debate', value: $debate)
            ->setParameter(key: 'lastCheck', value: $mostRecentFileModificationDate)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<User>
     */
    public function findParticipantForCollectStep(CollectStep $collectStep, int $offset, int $limit): array
    {
        $voteMin = $collectStep->getVotesMin();
        $subQueryBuilder = $this->createQueryBuilder(alias: 'uv');
        $subQuery = $subQueryBuilder->select(select: 'IDENTITY(userVote.user)')
            ->from(from: 'CapcoAppBundle:ProposalCollectVote', alias: 'userVote')
            ->where(predicates: 'userVote.collectStep = :collectStep')
            ->andWhere('userVote.isAccounted = 1')
            ->groupBy(groupBy: 'userVote.user')
        ;

        if (null !== $voteMin) {
            $subQuery->having(having: $subQueryBuilder->expr()->gte(x: 'COUNT(userVote.id)', y: $voteMin));
        }

        $subQueryDQL = $subQuery->getDQL();

        $queryBuilder = $this->createQueryBuilder(alias: 'user');

        $query = $queryBuilder->select(select: 'user')
            ->where(
                predicates: $queryBuilder->expr()->in(x: 'user.id', y: $subQueryDQL)
            )
            ->andWhere('user.confirmationToken IS NULL')
            ->setParameter(key: 'collectStep', value: $collectStep)
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
            ->getQuery()
        ;

        return $query->getResult();
    }

    /**
     * @param null|array{created_at: string, id: string} $cursor
     *
     * @return list<array<string, mixed>>
     */
    public function findBatchForExport(int $limit, ?array $cursor, string $locale): array
    {
        $sql = <<<'SQL'
            SELECT u.id, u.username, u.email, u.roles,
                   u.confirmation_token IS NULL AS email_confirmed,
                   u.created_at, u.updated_at, u.last_login, u.enabled, u.confirmed_account_at,
                   u.locked, u.gender, u.firstname, u.lastname, u.usage_firstname, u.usage_lastname, u.date_of_birth,
                   u.website_url, u.biography, u.postal_address, u.deleted_account_at,
                   u.anonymized_at, u.facebook_id, u.consent_internal_communication,
                   u.consent_external_communication, u.user_identification_code,
                   (
                       SELECT translation.name
                       FROM user_type_translation translation
                       WHERE translation.translatable_id = u.user_type_id
                         AND BINARY translation.locale = :locale
                   ) AS user_type_name
            FROM fos_user u
            WHERE u.roles NOT LIKE '%SUPER%'
            SQL;
        $parameters = ['locale' => $locale, 'limit' => $limit];

        if (null !== $cursor) {
            $sql .= ' AND (u.created_at < :cursor_date OR (u.created_at = :cursor_date AND u.id < :cursor_id))';
            $parameters['cursor_date'] = $cursor['created_at'];
            $parameters['cursor_id'] = $cursor['id'];
        }

        $sql .= ' ORDER BY u.created_at DESC, u.id DESC LIMIT :limit';

        return array_values(array: $this->getEntityManager()->getConnection()->fetchAllAssociative(query: $sql, params: $parameters, types: ['limit' => ParameterType::INTEGER]));
    }

    /**
     * @param list<string> $userIds
     *
     * @return array<string, list<null|string>>
     */
    public function findGroupTitlesForExport(array $userIds): array
    {
        $rows = $this->getEntityManager()->getConnection()->executeQuery(
            sql: <<<'SQL'
                SELECT membership.user_id, user_group.title
                FROM user_in_group membership
                INNER JOIN user_group ON user_group.id = membership.group_id
                WHERE membership.user_id IN (?)
                ORDER BY membership.user_id, membership.id
                SQL,
            params: [$userIds],
            types: [Connection::PARAM_STR_ARRAY]
        );

        $titlesByUser = [];

        /** @var array{user_id: string, title: null|string} $row */
        foreach ($rows->iterateAssociative() as $row) {
            $titlesByUser[$row['user_id']][] = $row['title'];
        }

        return $titlesByUser;
    }

    public function hasNewUsers(\DateTimeInterface $since): bool
    {
        return false !== $this->getEntityManager()->getConnection()->fetchOne(
            query: 'SELECT 1 FROM fos_user WHERE created_at > ? OR updated_at > ? LIMIT 1',
            params: [$since, $since],
            types: [Types::DATETIME_MUTABLE, Types::DATETIME_MUTABLE]
        );
    }

    /**
     * @param array<string, array<int, string>|string> $search
     */
    public function getStringOfFieldAndTerm(array $search): string
    {
        $fields = $search['fields'];

        $sql = '';

        foreach ($fields as $field) {
            if ($field === $fields[0]) {
                $sql .= ' AND (u.' . $field . ' LIKE :term';
            } else {
                $sql .= ' OR u.' . $field . ' LIKE :term';
            }
        }

        return $sql . ')';
    }

    /**
     * @param array<string, string>                         $roles
     * @param null|array<string, array<int, string>|string> $search
     *
     * @return array<User>
     */
    public function getContributorsWithRole(array $roles, string $direction, ?string $field = null, ?array $search = null): array
    {
        $em = $this->getEntityManager();
        $rsm = new ResultSetMappingBuilder(em: $em);

        $rsm->addRootEntityFromClassMetadata(class: User::class, alias: 'u');
        $term = $search['term'] ?? null;

        $sql = '';

        if (\in_array(needle: ContributorsRole::ROLE_SUPER_ADMIN, haystack: $roles)) {
            $sql .= "SELECT u.*
                FROM fos_user u
                WHERE roles LIKE '%ROLE_SUPER_ADMIN%'";
            if ($term) {
                $sql .= $this->getStringOfFieldAndTerm(search: $search);
            }
        }

        if (\in_array(needle: ContributorsRole::ROLE_ADMIN, haystack: $roles)) {
            if ('' !== $sql) {
                $sql .= ' UNION ';
            }
            $sql .= "SELECT u.*
                FROM fos_user u
                WHERE roles like '%ROLE_ADMIN%' AND roles NOT LIKE '%ROLE_SUPER_ADMIN%'";
            if ($term) {
                $sql .= $this->getStringOfFieldAndTerm(search: $search);
            }
        }

        if (\in_array(needle: ContributorsRole::ROLE_USER, haystack: $roles)) {
            if ('' !== $sql) {
                $sql .= ' UNION ';
            }
            $sql .= "SELECT u.*
                FROM fos_user u
                LEFT JOIN organization_member om ON u.id = om.user_id
                WHERE roles LIKE '%ROLE_USER%' AND roles NOT LIKE '%ROLE_ADMIN%' AND roles NOT LIKE '%ROLE_SUPER_ADMIN%' AND om.id is null";
            if ($term) {
                $sql .= $this->getStringOfFieldAndTerm(search: $search);
            }
        }

        if (\in_array(needle: ContributorsRole::ORGANIZATION, haystack: $roles)) {
            if ('' !== $sql) {
                $sql .= ' UNION ';
            }
            $sql .= 'SELECT u.*
                FROM fos_user u
                JOIN organization_member om ON u.id = om.user_id';
            if ($term) {
                $sql .= $this->getStringOfFieldAndTerm(search: $search);
            }
        }

        if ($field) {
            $sql .= ' ORDER BY ' . $field . ' ' . $direction;
        }

        $query = $em->createNativeQuery(sql: $sql, rsm: $rsm);
        if ($term) {
            $query->setParameter(key: 'term', value: '%' . $term . '%');
        }

        if ($field) {
            $query->setParameter(key: 'field', value: $field);
        }
        $query->setParameter(key: 'direction', value: $direction);

        return $query->getResult();
    }

    /**
     * @param array<string>                                 $roles
     * @param null|array<string, array<int, string>|string> $search
     */
    public function countContributorsWithRole(array $roles, ?array $search): int
    {
        $term = $search['term'] ?? null;

        $sql = '';

        if (\in_array(needle: ContributorsRole::ROLE_SUPER_ADMIN, haystack: $roles)) {
            $sql .= "SELECT COUNT(*)
                FROM fos_user u
                WHERE roles LIKE '%ROLE_SUPER_ADMIN%'";
            if ($term) {
                $sql .= $this->getStringOfFieldAndTerm(search: $search);
            }
        }

        if (\in_array(needle: ContributorsRole::ROLE_ADMIN, haystack: $roles)) {
            if ('' !== $sql) {
                $sql .= ' UNION ';
            }
            $sql .= "SELECT COUNT(*)
                FROM fos_user u
                WHERE roles like '%ROLE_ADMIN%' AND roles NOT LIKE '%ROLE_SUPER_ADMIN%'";
            if ($term) {
                $sql .= $this->getStringOfFieldAndTerm(search: $search);
            }
        }

        if (\in_array(needle: ContributorsRole::ROLE_USER, haystack: $roles)) {
            if ('' !== $sql) {
                $sql .= ' UNION ';
            }
            $sql .= "SELECT COUNT(*)
                FROM fos_user u
                LEFT JOIN organization_member om ON u.id = om.user_id
                WHERE roles LIKE '%ROLE_USER%' AND roles NOT LIKE '%ROLE_ADMIN%' AND roles NOT LIKE '%ROLE_SUPER_ADMIN%' AND om.id is null";
            if ($term) {
                $sql .= $this->getStringOfFieldAndTerm(search: $search);
            }
        }

        if (\in_array(needle: ContributorsRole::ORGANIZATION, haystack: $roles)) {
            if ('' !== $sql) {
                $sql .= ' UNION ';
            }
            $sql .= 'SELECT COUNT(*)
                FROM fos_user u
                JOIN organization_member om ON u.id = om.user_id';
            if ($term) {
                $sql .= $this->getStringOfFieldAndTerm(search: $search);
            }
        }

        $param = [];
        if ($term) {
            $param = ['term' => '%' . $term . '%'];
        }

        $conn = $this->getEntityManager()->getConnection();
        $stmt = $conn->executeQuery(sql: $sql, params: $param);

        $results = $stmt->fetchFirstColumn();

        $total = 0;
        foreach ($results as $result) {
            $total += $result;
        }

        return $total;
    }

    public function hasNewVotersOrUpdatedUsersForSelection(SelectionStep $selectionStep, \DateTime $mostRecentFileModificationDate): bool
    {
        $voteQueryBuilder = $this->createQueryBuilder(alias: 'uv');
        $userVoteQuery = $voteQueryBuilder->select(select: 'count(userVote.id)')
            ->from(from: 'CapcoAppBundle:ProposalSelectionVote', alias: 'userVote')
            ->where(predicates: 'userVote.selectionStep = :selectionStep')
            ->andWhere('userVote.isAccounted = 1')
            ->andWhere('userVote.createdAt > :lastCheck')
            ->setParameter(key: 'selectionStep', value: $selectionStep)
            ->setParameter(key: 'lastCheck', value: $mostRecentFileModificationDate)
            ->getQuery()
        ;

        if ($userVoteQuery->getSingleScalarResult() > 0) {
            return true;
        }

        $userQueryBuilder = $this->createQueryBuilder(alias: 'user');
        $userQuery = $userQueryBuilder->select(select: 'count(distinct user.id)')
            ->join(join: 'CapcoAppBundle:ProposalSelectionVote', alias: 'userVote', conditionType: 'WITH', condition: 'userVote.user = user.id')
            ->where(predicates: 'userVote.selectionStep = :selectionStep')
            ->andWhere('user.confirmationToken IS NULL')
            ->andWhere('user.updatedAt > :lastCheck')
            ->setParameter(key: 'selectionStep', value: $selectionStep)
            ->setParameter(key: 'lastCheck', value: $mostRecentFileModificationDate)
            ->getQuery()
        ;

        if ($userQuery->getSingleScalarResult() > 0) {
            return true;
        }

        return false;
    }

    /**
     * @return array<User>
     */
    public function findVotersForSelection(SelectionStep $selectionStep, int $offset, int $limit): array
    {
        $subQueryBuilder = $this->createQueryBuilder(alias: 'uv');
        $subQuery = $subQueryBuilder->select(select: 'IDENTITY(userVote.user)')
            ->from(from: 'CapcoAppBundle:ProposalSelectionVote', alias: 'userVote')
            ->where(predicates: 'userVote.selectionStep = :selectionStep')
            ->andWhere('userVote.isAccounted = 1')
            ->getDQL()
        ;

        $queryBuilder = $this->createQueryBuilder(alias: 'user');
        $query = $queryBuilder->select(select: 'user')
            ->where(
                predicates: $queryBuilder->expr()->in(x: 'user.id', y: $subQuery)
            )
            ->andWhere('user.confirmationToken IS NULL')
            ->setParameter(key: 'selectionStep', value: $selectionStep)
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
            ->getQuery()
        ;

        return $query->getResult();
    }

    public function countSelectionConfirmedParticipants(SelectionStep $selectionStep): int
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT
                (
                    SELECT COUNT(DISTINCT v.voter_id)
                    FROM votes v
                    JOIN fos_user u ON v.voter_id = u.id AND u.confirmation_token IS NULL
                    WHERE v.selection_step_id = :step AND v.is_accounted = 1 AND v.completion_status = 'COMPLETED'
                 ) +
                (
                    SELECT COUNT(DISTINCT v.participant_id)
                    FROM votes v
                    JOIN participant p ON v.participant_id = p.id
                    WHERE v.selection_step_id = :step AND v.is_accounted = 1 AND v.completion_status = 'COMPLETED'
            ) AS TOTAL;
    ";

        return (int) $conn->fetchOne(query: $sql, params: [
            'step' => $selectionStep->getId(),
        ]);
    }

    /**
     * @param array<int, string> $participantsIds
     */
    public function hasNewParticipantsForAConsultation(array $participantsIds, \DateTimeInterface $mostRecentFileModificationDate): bool
    {
        $qb = $this->createQueryBuilder(alias: 'u')
            ->select(select: 'count(u.id)')
            ->where(predicates: 'u.id IN (:participantsIds)')
            ->andWhere('u.updatedAt > :lastCheck')
            ->setParameter(key: 'lastCheck', value: $mostRecentFileModificationDate)
            ->setParameter(key: 'participantsIds', value: $participantsIds)
        ;

        if ($qb->getQuery()->getSingleScalarResult() > 0) {
            return true;
        }

        return false;
    }

    /**
     * @return User[]
     */
    public function getParticipantsIdsConfirmedForAConsultation(ConsultationStep $consultationStep): array
    {
        $participantsOpinion = $this->findConsultationStepOpinionContributorsWithCount(step: $consultationStep, hasOnlyUsersConfirmed: true);
        $participantsOpinionVoters = $this->findConsultationStepOpinionVotersWithCount(step: $consultationStep, hasOnlyUsersConfirmed: true);
        $participantsArgument = $this->findConsultationStepArgumentVotersWithCount(step: $consultationStep, hasOnlyUsersConfirmed: true);
        $participantsArgumentVoters = $this->findConsultationStepArgumentVotersWithCount(step: $consultationStep, hasOnlyUsersConfirmed: true);
        $participantsSource = $this->findConsultationStepSourceContributorsWithCount(step: $consultationStep, hasOnlyUsersConfirmed: true);
        $participantsSourceVoters = $this->findConsultationStepSourceVotersWithCount(step: $consultationStep, hasOnlyUsersConfirmed: true);
        $participantsVersion = $this->findConsultationStepVersionContributorsWithCount(step: $consultationStep, hasOnlyUsersConfirmed: true);
        $participantsVersionVoters = $this->findConsultationStepVersionVotersWithCount(step: $consultationStep, hasOnlyUsersConfirmed: true);

        $participants = array_merge(
            $participantsOpinion,
            $participantsOpinionVoters,
            $participantsArgument,
            $participantsArgumentVoters,
            $participantsSource,
            $participantsSourceVoters,
            $participantsVersion,
            $participantsVersionVoters
        );

        return array_unique(array: array_column(array: $participants, column_key: 'id'));
    }

    /**
     * @param null|list<string> $ids
     *
     * @return array<int, array{id: string, email: string, lastLogin: ?\DateTime, anonymizationReminderEmailToken: string, anonymizationReminderMessageId: ?string}>
     */
    public function findInactiveUsersEmailAndAnonToken(\DatetimeInterface $inactivityLimitDate, int $limit, ?string $afterId = null, ?array $ids = null, bool $idsOnly = false): array
    {
        $qb = $this->inactiveUsersReminderQuery(inactivityLimitDate: $inactivityLimitDate)
            ->select(select: $idsOnly ? 'u.id' : 'u.id, u.email, u.lastLogin, u.anonymizationReminderEmailToken, u.anonymizationReminderMessageId')
            ->orderBy(sort: 'u.id', order: 'ASC')
            ->setMaxResults(maxResults: $limit)
        ;

        if (null !== $afterId) {
            $qb->andWhere('u.id > :afterId')->setParameter(key: 'afterId', value: $afterId);
        }
        if (null !== $ids) {
            $qb->andWhere('u.id IN (:ids)')->setParameter(key: 'ids', value: $ids);
        }

        return $qb->getQuery()->getArrayResult();
    }

    public function countInactiveUsersForReminder(\DateTimeInterface $inactivityLimitDate): int
    {
        return (int) $this->inactiveUsersReminderQuery(inactivityLimitDate: $inactivityLimitDate)
            ->select(select: 'COUNT(u.id)')->getQuery()->getSingleScalarResult()
        ;
    }

    /** @param \Closure(?string): (null|bool|string) $sendOrCheck */
    public function processAnonymizationReminder(
        string $id,
        string $email,
        ?\DateTimeInterface $lastLogin,
        \DateTimeInterface $inactivityLimitDate,
        ?string $messageId,
        int $reminderDays,
        \Closure $sendOrCheck,
    ): bool {
        $conn = $this->getEntityManager()->getConnection();

        return $conn->transactional(func: static function () use ($conn, $id, $email, $lastLogin, $inactivityLimitDate, $messageId, $reminderDays, $sendOrCheck): bool {
            $eligible = $conn->fetchOne(query: <<<'SQL'
                SELECT u.id
                FROM fos_user u
                LEFT JOIN organization_member om ON om.user_id = u.id
                WHERE u.id = :id
                    AND u.email = :email
                    AND u.last_login <=> :lastLogin
                    AND COALESCE(u.last_login, u.created_at) < :inactivityLimitDate
                    AND u.anonymized_at IS NULL
                    AND u.anonymization_reminder_email_sent_at IS NULL
                    AND u.anonymization_eligibility_at IS NULL
                    AND u.anonymization_reminder_message_id <=> :messageId
                    AND u.anonymization_reminder_email_token IS NOT NULL
                    AND (u.confirmation_token IS NULL OR u.anonymization_reminder_message_id IS NOT NULL)
                    AND u.roles NOT LIKE '%ADMIN%'
                    AND u.roles NOT LIKE '%MEDIATOR%'
                    AND om.id IS NULL
                FOR UPDATE
                SQL, params: [
                'id' => $id,
                'email' => $email,
                'lastLogin' => $lastLogin?->format(format: 'Y-m-d H:i:s'),
                'inactivityLimitDate' => $inactivityLimitDate->format(format: 'Y-m-d H:i:s'),
                'messageId' => $messageId,
            ]);
            if (false === $eligible) {
                return true;
            }

            $result = $sendOrCheck($messageId);

            if (MailChimpClient::REJECTED === $result) {
                $conn->executeStatement(sql: <<<'SQL'
                    UPDATE fos_user
                    SET anonymization_reminder_email_token = NULL,
                        anonymization_reminder_message_id = NULL
                    WHERE id = :id
                    SQL, params: ['id' => $id]);

                return true;
            }

            if (null !== $result) {
                $conn->executeStatement(sql: <<<'SQL'
                    UPDATE fos_user
                    SET anonymization_reminder_email_sent_at = IF(:sent, NOW(), NULL),
                        anonymization_eligibility_at = IF(:sent, DATE_ADD(NOW(), INTERVAL :reminderDays DAY), NULL),
                        anonymization_reminder_message_id = :messageId
                    WHERE id = :id
                    SQL, params: [
                    'id' => $id,
                    'sent' => (int) (true === $result),
                    'reminderDays' => $reminderDays,
                    'messageId' => \is_string(value: $result) ? $result : null,
                ]);
            }

            return false !== $result;
        });
    }

    public function findWithContributionsByProjectAndParticipant(Project $project, User $user): bool
    {
        $em = $this->getEntityManager();
        $sql = "
            SELECT u.id
            FROM fos_user u
            JOIN project_abstractstep pas ON pas.project_id = :projectId
            JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect', 'selection')
            JOIN votes v ON v.voter_id = u.id AND (v.selection_step_id = s.id OR v.collect_step_id = s.id) AND v.is_accounted = 1
            WHERE u.id = :userId
            UNION
            SELECT u.id
            FROM fos_user u
            JOIN project_abstractstep pas ON pas.project_id = :projectId
            JOIN step s ON pas.step_id = s.id AND s.step_type IN ('questionnaire')
            JOIN reply r ON r.author_id = u.id AND r.completion_status = 'COMPLETED'
            JOIN questionnaire q ON r.questionnaire_id = q.id AND s.id = q.step_id
            WHERE u.id = :userId
            UNION
            SELECT u.id
            FROM fos_user u
            JOIN project_abstractstep pas ON pas.project_id = :projectId
            JOIN step s ON pas.step_id = s.id AND s.step_type IN ('collect')
            JOIN proposal_form pf ON pf.step_id = s.id
            JOIN proposal p ON p.proposal_form_id = pf.id AND p.author_id = u.id
            WHERE u.id = :userId
";
        $params = ['projectId' => $project->getId(), 'userId' => $user->getId()];

        return $em->getConnection()->executeStatement(sql: $sql, params: $params) > 0;
    }

    protected function getIsEnabledQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'u')->andWhere('u.enabled = true');
    }

    private function inactiveUsersReminderQuery(\DateTimeInterface $inactivityLimitDate): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'u')
            ->leftJoin(join: 'u.memberOfOrganizations', alias: 'om')
            ->where(
                predicates: "(u.roles NOT LIKE '%ADMIN%' AND u.roles NOT LIKE '%MEDIATOR%')
                AND om IS NULL
                AND COALESCE(u.lastLogin, u.createdAt) < :inactivityLimitDate
                AND u.email IS NOT NULL
                AND u.anonymizationReminderEmailToken IS NOT NULL
                AND u.anonymizationReminderEmailSentAt IS NULL
                AND (u.confirmationToken IS NULL OR u.anonymizationReminderMessageId IS NOT NULL)
            "
            )
            ->setParameter(key: 'inactivityLimitDate', value: $inactivityLimitDate->format(format: 'Y-m-d H:i:s'))
        ;
    }

    private function getConfirmedParticipantsFromCollectOrSelectionStep(QueryBuilder $qb, bool $isCollectStep = true): QueryBuilder
    {
        $votesProperty = $isCollectStep ? 'collectVotes' : 'selectionVotes';
        $accessToStepProperty = $isCollectStep ? 'proposalForm' : 'selections';

        return $qb
            ->innerJoin(join: 'user.proposals', alias: 'proposal', conditionType: 'WITH', condition: 'proposal.published = 1')
            ->leftJoin(join: sprintf('proposal.%s', $votesProperty), alias: $votesProperty, conditionType: 'WITH', condition: sprintf('%s.isAccounted = true', $votesProperty))
            ->leftJoin(join: 'proposal.comments', alias: 'proposalComment')
            ->leftJoin(join: 'proposalComment.author', alias: 'proposalCommentAuthor', conditionType: 'WITH', condition: 'proposalCommentAuthor.confirmationToken IS NULL')
            ->leftJoin(join: 'proposalComment.votes', alias: 'proposalCommentVote')
            ->leftJoin(join: 'proposalCommentVote.user', alias: 'proposalCommentVoteUser', conditionType: 'WITH', condition: 'proposalCommentVoteUser.confirmationToken IS NULL')
            ->leftJoin(join: 'proposal.reports', alias: 'proposalReport')
            ->leftJoin(join: 'proposalReport.Reporter', alias: 'proposalReportUser', conditionType: 'WITH', condition: 'proposalReportUser.confirmationToken IS NULL')
            ->leftJoin(join: 'CapcoAppBundle:Post', alias: 'post', conditionType: 'WITH', condition: 'proposal MEMBER OF post.proposals')
            ->leftJoin(join: 'post.authors', alias: 'postAuthorRelation')
            ->leftJoin(join: 'postAuthorRelation.author', alias: 'postAuthor', conditionType: 'WITH', condition: 'postAuthor.confirmationToken IS NULL')
            ->leftJoin(join: 'post.comments', alias: 'postComment')
            ->leftJoin(join: 'postComment.author', alias: 'postCommentAuthor', conditionType: 'WITH', condition: 'postCommentAuthor.confirmationToken IS NULL')
            ->leftJoin(join: 'postComment.votes', alias: 'postCommentVote')
            ->leftJoin(join: 'postCommentVote.user', alias: 'postCommentVoteUser', conditionType: 'WITH', condition: 'postCommentVoteUser.confirmationToken IS NULL')
            ->leftJoin(join: 'postComment.Reports', alias: 'postCommentReport')
            ->leftJoin(join: 'postCommentReport.Reporter', alias: 'postCommentReportUser', conditionType: 'WITH', condition: 'postCommentReportUser.confirmationToken IS NULL')
            ->leftJoin(join: sprintf('proposal.%s', $accessToStepProperty), alias: $accessToStepProperty, conditionType: !$isCollectStep ? 'WITH' : null, condition: !$isCollectStep ? sprintf('%s.selectionStep = :step', $accessToStepProperty) : null)
        ;
    }
}
