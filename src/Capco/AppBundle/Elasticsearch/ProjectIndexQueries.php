<?php

namespace Capco\AppBundle\Elasticsearch;

use Capco\AppBundle\Entity;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

class ProjectIndexQueries
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /** @return list<QueryBuilder> */
    public function forProject(string $projectId): array
    {
        $step = 'projectAbstractStep.project';
        $stepRelation = "step.{$step}";
        $proposal = "proposalForm.{$stepRelation}";
        $opinion = "consultation.{$stepRelation}";
        $version = "parent.{$opinion}";
        $reply = "questionnaire.{$stepRelation}";
        $post = ['projects', "proposals.{$proposal}"];
        $event = ['projects', "steps.{$step}"];
        $comments = [
            Entity\ProposalComment::class => ["proposal.{$proposal}"],
            Entity\ProposalAnalysisComment::class => ["proposalAnalysis.proposal.{$proposal}"],
            Entity\PostComment::class => $this->through(association: 'post', paths: $post),
            Entity\EventComment::class => $this->through(association: 'Event', paths: $event),
        ];
        $consultationContribution = ["opinion.{$opinion}", "opinionVersion.{$version}"];
        $question = 'question.questionnaireAbstractQuestion';
        $scopes = $comments + [
            Entity\Proposal::class => [$proposal],
            Entity\ProposalStatistics::class => ["proposal.{$proposal}"],
            Entity\ProposalCollectVote::class => ["collectStep.{$step}"],
            Entity\ProposalSelectionVote::class => ["selectionStep.{$step}"],
            Entity\Consultation::class => [$stepRelation],
            Entity\Opinion::class => [$opinion],
            Entity\OpinionVersion::class => [$version],
            Entity\Source::class => $consultationContribution,
            Entity\Argument::class => $consultationContribution,
            Entity\OpinionVote::class => ["opinion.{$opinion}"],
            Entity\OpinionVersionVote::class => ["opinionVersion.{$version}"],
            Entity\SourceVote::class => $this->through(association: 'source', paths: $consultationContribution),
            Entity\ArgumentVote::class => $this->through(association: 'argument', paths: $consultationContribution),
            Entity\Debate\DebateArgument::class => ["debate.{$stepRelation}"],
            Entity\Debate\DebateAnonymousArgument::class => ["debate.{$stepRelation}"],
            Entity\Debate\DebateAnonymousVote::class => ["debate.{$stepRelation}"],
            Entity\Debate\DebateVote::class => ["debate.{$stepRelation}"],
            Entity\Debate\DebateArgumentVote::class => ["debateArgument.debate.{$stepRelation}"],
            Entity\Debate\DebateAnonymousArgumentVote::class => ["debateAnonymousArgument.debate.{$stepRelation}"],
            Entity\Reply::class => [$reply],
            Entity\Responses\AbstractResponse::class => [
                "reply.{$reply}",
                "proposal.{$proposal}",
                "analysis.proposal.{$proposal}",
                "proposalEvaluation.proposal.{$proposal}",
            ],
            Entity\Follower::class => ["proposal.{$proposal}", "opinion.{$opinion}", "opinionVersion.{$version}"],
            Entity\Event::class => $event,
            Entity\Post::class => $post,
        ];

        $queries = [];
        foreach ($scopes as $class => $paths) {
            $queries[] = $this->scopedQuery(class: $class, alias: 'a', paths: $paths)->setParameter(key: 'projectId', value: $projectId);
        }

        $analysisQuestionnaires = $this->scopedQuery(class: Entity\AnalysisConfiguration::class, alias: 'ac', paths: [$proposal])
            ->select(select: 'IDENTITY(ac.evaluationForm)')
        ;
        $analysisChoices = $this->entityManager->getRepository(Entity\QuestionChoice::class)->createQueryBuilder(alias: 'qc')
            ->select(select: 'qc.id')
            ->innerJoin(join: 'qc.question', alias: 'q')
            ->innerJoin(join: 'q.questionnaireAbstractQuestion', alias: 'qaq')
            ->where(predicates: "IDENTITY(qaq.questionnaire) IN ({$analysisQuestionnaires->getDQL()})")
        ;
        $queries[] = $this->scopedQuery(class: Entity\QuestionChoice::class, alias: 'a', paths: [
            "{$question}.questionnaire.{$stepRelation}",
            "{$question}.questionnaire.proposalForm.{$stepRelation}",
            "{$question}.proposalForm.{$stepRelation}",
        ])
            ->orWhere("a.id IN ({$analysisChoices->getDQL()})")
            ->setParameter(key: 'projectId', value: $projectId)
        ;

        // Each comment subtype has its own association to the project.
        $commentVotes = $this->entityManager->getRepository(Entity\CommentVote::class)->createQueryBuilder(alias: 'a');
        foreach (array_keys(array: $comments) as $index => $class) {
            $alias = 'c' . $index;
            $commentIds = $this->scopedQuery(class: $class, alias: $alias, paths: $comments[$class])->select(select: "{$alias}.id");
            $commentVotes->orWhere("IDENTITY(a.comment) IN ({$commentIds->getDQL()})");
        }
        $queries[] = $commentVotes->distinct()->setParameter(key: 'projectId', value: $projectId);

        $proposalThemes = $this->scopedQuery(class: Entity\Proposal::class, alias: 'p', paths: [$proposal])->select(select: 'IDENTITY(p.theme)');
        $projectThemes = $this->scopedQuery(class: Entity\Theme::class, alias: 't', paths: ['projects'])->select(select: 't.id');
        $queries[] = $this->entityManager->getRepository(Entity\Theme::class)->createQueryBuilder(alias: 'a')
            ->distinct()
            ->where(predicates: "a.id IN ({$projectThemes->getDQL()}) OR a.id IN ({$proposalThemes->getDQL()})")
            ->setParameter(key: 'projectId', value: $projectId)
        ;

        $proposalDistricts = $this->scopedQuery(class: Entity\Proposal::class, alias: 'p', paths: [$proposal])->select(select: 'IDENTITY(p.district)');
        $projectDistricts = $this->scopedQuery(class: Entity\District\ProjectDistrictPositioner::class, alias: 'd', paths: ['project'])
            ->select(select: 'IDENTITY(d.district)')
        ;
        $formDistricts = $this->scopedQuery(class: Entity\District\ProposalDistrict::class, alias: 'fd', paths: ["form.{$stepRelation}"])
            ->select(select: 'fd.id')
        ;
        $queries[] = $this->entityManager->getRepository(Entity\District\AbstractDistrict::class)->createQueryBuilder(alias: 'a')
            ->where(predicates: "a.id IN ({$projectDistricts->getDQL()}) OR a.id IN ({$proposalDistricts->getDQL()}) OR a.id IN ({$formDistricts->getDQL()})")
            ->setParameter(key: 'projectId', value: $projectId)
        ;

        usort(array: $queries, callback: static fn (QueryBuilder $left, QueryBuilder $right): int => $left->getRootEntities()[0]::getElasticsearchPriority()
            <=> $right->getRootEntities()[0]::getElasticsearchPriority());

        return $queries;
    }

    /** @param list<string> $paths */
    private function scopedQuery(string $class, string $alias, array $paths): QueryBuilder
    {
        $query = $this->entityManager->getRepository($class)->createQueryBuilder(alias: $alias);
        if (1 === \count(value: $paths)) {
            return $this->joinProject(query: $query, alias: $alias, path: $paths[0]);
        }

        // Keep to-many joins in ID subqueries. Doctrine also requires an outer DISTINCT when iterating them.
        $query->distinct();
        foreach ($paths as $index => $path) {
            $subAlias = $alias . 's' . $index;
            $subquery = $this->entityManager->createQueryBuilder()->select(select: "{$subAlias}.id")->from(from: $class, alias: $subAlias);
            $this->joinProject(query: $subquery, alias: $subAlias, path: $path);
            $query->orWhere("{$alias}.id IN ({$subquery->getDQL()})");
        }

        return $query;
    }

    private function joinProject(QueryBuilder $query, string $alias, string $path): QueryBuilder
    {
        $parent = $alias;
        foreach (explode(separator: '.', string: $path) as $index => $association) {
            $child = $alias . 'j' . $index;
            $query->innerJoin(join: "{$parent}.{$association}", alias: $child);
            $parent = $child;
        }

        return $query->andWhere("{$parent}.id = :projectId");
    }

    /**
     * @param list<string> $paths
     *
     * @return list<string>
     */
    private function through(string $association, array $paths): array
    {
        $transform = static fn (string $path): string => "{$association}.{$path}";

        $mappedPaths = [];

        foreach ($paths as $path) {
            $mappedPaths[] = $transform(path: $path);
        }

        return $mappedPaths;
    }
}
