<?php

namespace Capco\AppBundle\CivicIA;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\CivicIAAnalyzableInterface;
use Capco\AppBundle\Enum\CivicIASentimentEnum;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Error\UserError;

class CivicIAMassUpdater
{
    final public const NOT_FOUND = 'NOT_FOUND';
    final public const INVALID_JSON = 'INVALID_JSON';

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $entityManager,
        private readonly Indexer $indexer
    ) {}

    public function __invoke(string $json, User $viewer): array
    {
        $results = [];
        foreach ($this->getDataFromJson(json: $json) as $datum) {
            $this->checkDatumFields(datum: $datum);
            $results[] = $this->updateFromDatum(datum: $datum, viewer: $viewer);
        }

        $this->entityManager->flush();

        foreach ($results as $result) {
            $this->indexer->index(entityFQN: ClassUtils::getClass(object: $result), identifier: $result->getId());
        }
        $this->indexer->finishBulk();

        return $results;
    }

    public function updateOne(
        CivicIAAnalyzableInterface $analyzable,
        ?string $category,
        ?int $readability,
        ?string $sentiment,
        ?array $categoryDetails = null,
        ?object $sentimentDetails = null
    ): CivicIAAnalyzableInterface {
        $analyzable->setIaCategory(iaCategory: $category);
        $analyzable->setIaReadability(iaReadability: $readability);
        $analyzable->setIaSentiment(iaSentiment: $sentiment);
        if ($categoryDetails) {
            $analyzable->setIaCategoryDetails(iaCategoryDetails: json_encode(value: $categoryDetails));
        }
        if ($sentimentDetails) {
            $analyzable->setIaSentimentDetails(iaSentimentDetails: json_encode(value: $sentimentDetails));
        }

        return $analyzable;
    }

    private function updateFromDatum(object $datum, User $viewer): CivicIAAnalyzableInterface
    {
        $analyzable = $this->getAnalyzable(analyzableId: $datum->value_id, viewer: $viewer);
        $this->updateOne(
            analyzable: $analyzable,
            category: $datum->categories,
            readability: $datum->lisibilite,
            sentiment: $datum->sentiment,
            categoryDetails: $datum->categories_details ?? null,
            sentimentDetails: $datum->sentiment_score ?? null
        );

        return $analyzable;
    }

    private function getDataFromJson(string $json): array
    {
        $data = json_decode(json: $json);
        if (\is_array(value: $data)) {
            return $data;
        }

        throw new UserError(message: self::INVALID_JSON);
    }

    private function getAnalyzable(string $analyzableId, User $viewer): CivicIAAnalyzableInterface
    {
        $analyzable = $this->globalIdResolver->resolve(uuidOrGlobalId: $analyzableId, userOrAnon: $viewer);
        if ($analyzable instanceof CivicIAAnalyzableInterface) {
            return $analyzable;
        }

        throw new UserError(message: self::NOT_FOUND);
    }

    private function checkDatumFields(object $datum): void
    {
        if (
            !isset($datum->value_id)
            || !isset($datum->categories)
            || !isset($datum->lisibilite)
            || !isset($datum->sentiment)
            || !CivicIASentimentEnum::isValid(value: $datum->sentiment)
        ) {
            throw new UserError(message: self::INVALID_JSON);
        }
    }
}
