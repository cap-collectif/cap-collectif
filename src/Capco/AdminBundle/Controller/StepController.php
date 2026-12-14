<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\MatchQuery;
use Elastica\Query\Term;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Entity;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class StepController extends CRUDController
{
    /**
     * Used for autocompletion of proposals in StepAdmin.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     *
     * @Route("/admin/project/{projectId}/proposals_autocomplete", name="capco_admin_proposals_autocomplete")
     *
     * @Entity("project", options={"mapping": {"projectId": "id"}})
     */
    public function retrieveProposalsAutocompleteItemsAction(Request $request, Project $project)
    {
        $titleQuery = new MatchQuery();
        $titleQuery->setFieldQuery(field: 'title.autocomplete', query: $request->query->get(key: 'q'));
        $titleQuery->setFieldParam(field: 'title.autocomplete', key: 'analyzer', value: 'standard');

        $boolQuery = new BoolQuery();
        $boolQuery->addMust(args: $titleQuery);
        $boolQuery->addMust(
            args: new Term(term: [
                'proposalForm.id' => $project
                    ->getFirstStep()
                    ->getProposalForm()
                    ->getId(),
            ])
        );
        $boolQuery->addFilter(
            filter: new Term(term: ['objectType' => ['value' => Proposal::getElasticsearchTypeName()]])
        );
        $query = new Query(query: $boolQuery);
        $query->setTrackTotalHits(trackTotalHits: true);
        $query->setSource(params: ['id', 'title']);
        $results = $this->get(id: Indexer::class)->search($query);

        $items = [];

        foreach ($results->getResults() as $key => $result) {
            $items[$key] = ['id' => $result->getData()['id'], 'label' => $result->getData()['title']];
        }

        return new JsonResponse(data: [
            'status' => 'OK',
            'more' => false,
            'items' => $items,
        ]);
    }
}
