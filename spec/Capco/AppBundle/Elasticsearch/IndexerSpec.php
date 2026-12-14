<?php

namespace spec\Capco\AppBundle\Elasticsearch;

use Capco\AppBundle\Elasticsearch\Client;
use Capco\AppBundle\Elasticsearch\IndexableTypesRegistry;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\ArgumentVote;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\EventComment;
use Capco\AppBundle\Entity\OpinionVersionVote;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\AppBundle\Entity\PostComment;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Entity\SourceVote;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry as RegistryInterface;
use Doctrine\Persistence\Mapping\ClassMetadataFactory;
use Elastica\Index;
use PhpSpec\ObjectBehavior;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class IndexerSpec extends ObjectBehavior
{
    public function let(
        RegistryInterface $registry,
        SerializerInterface $serializer,
        Index $index,
        Client $client,
        LoggerInterface $logger,
        EntityManagerInterface $em,
        ClassMetadataFactory $factory,
        Stopwatch $stopwatch
    ): void {
        $registry->getManager()->willReturn($em);
        $em->getMetadataFactory()->willReturn($factory);
        $index->getClient()->willReturn($client);
        $index->getName()->willReturn('capco');
        $factory
            ->getAllMetadata()
            ->willReturn([
                new ClassMetadata(entityName: ProposalComment::class),
                new ClassMetadata(entityName: EventComment::class),
                new ClassMetadata(entityName: PostComment::class),
                new ClassMetadata(entityName: ValueResponse::class),
                new ClassMetadata(entityName: MediaResponse::class),
                new ClassMetadata(entityName: GlobalDistrict::class),
                new ClassMetadata(entityName: AbstractVote::class),
                new ClassMetadata(entityName: ProposalSelectionVote::class),
                new ClassMetadata(entityName: ProposalCollectVote::class),
                new ClassMetadata(entityName: SourceVote::class),
                new ClassMetadata(entityName: ArgumentVote::class),
                new ClassMetadata(entityName: OpinionVote::class),
                new ClassMetadata(entityName: OpinionVersionVote::class),
            ])
        ;

        $types = new IndexableTypesRegistry(registry: $registry->getWrappedObject(), cache: new ArrayAdapter());
        $this->beConstructedWith($registry, $serializer, $index, $logger, $stopwatch, $types);
    }

    public function it_is_initializable(): void
    {
        $this->shouldHaveType(Indexer::class);
    }

    public function it_remove_proposal_comment()
    {
        $this->itShouldDeleteIndex(class: ProposalComment::class, id: 'proposalComment3', type: '_doc');
    }

    public function it_remove_event_comment()
    {
        $this->itShouldDeleteIndex(class: EventComment::class, id: 'eventComment2', type: '_doc');
    }

    public function it_remove_post_comment()
    {
        $this->itShouldDeleteIndex(class: PostComment::class, id: 'postComment1', type: '_doc');
    }

    public function it_remove_value_response()
    {
        $this->itShouldDeleteIndex(class: ValueResponse::class, id: 'valueResponse1', type: '_doc');
    }

    public function it_remove_media_response()
    {
        $this->itShouldDeleteIndex(class: MediaResponse::class, id: 'mediaResponse1', type: '_doc');
    }

    public function it_remove_project_district()
    {
        $this->itShouldDeleteIndex(class: GlobalDistrict::class, id: 'district1', type: '_doc');
    }

    public function it_remove_vote()
    {
        $this->itShouldDeleteIndex(class: AbstractVote::class, id: 'vote1', type: '_doc');
    }

    public function it_remove_proposal_selection_vote()
    {
        $this->itShouldDeleteIndex(class: ProposalSelectionVote::class, id: 'proposalSelectionVote1', type: '_doc');
    }

    public function it_remove_argument_vote()
    {
        $this->itShouldDeleteIndex(class: ArgumentVote::class, id: 'argumentVote1', type: '_doc');
    }

    public function it_remove_source_vote()
    {
        $this->itShouldDeleteIndex(class: SourceVote::class, id: 'sourceVote1', type: '_doc');
    }

    public function it_remove_opinion_vote()
    {
        $this->itShouldDeleteIndex(class: OpinionVote::class, id: 'opinionVote1', type: '_doc');
    }

    public function it_remove_opinion_version_vote()
    {
        $this->itShouldDeleteIndex(class: OpinionVersionVote::class, id: 'opinionVersionVote1', type: '_doc');
    }

    public function it_remove_proposal_collect_vote()
    {
        $this->itShouldDeleteIndex(class: ProposalCollectVote::class, id: 'proposalCollectVote1', type: '_doc');
    }

    private function itShouldDeleteIndex(string $class, string $id, string $type)
    {
        $this->remove($class, $id);
        $this->__get(property: 'currentDeleteBulk')->shouldHaveCount(1);
        $document = $this->__get(property: 'currentDeleteBulk')[0];
        $document
            ->getId()
            ->shouldBe(\call_user_func(callback: [$class, 'getElasticsearchTypeName']) . ':' . $id)
        ;
    }
}
