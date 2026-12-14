<?php

namespace Capco\Tests;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

abstract class ResponseVisibilityWebTestCase extends IdentityWebTestCase
{
    protected function contribution(string $type, User $author): Proposal|Reply
    {
        if ('Proposal' === $type) {
            $form = $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []);
            $contribution = (new Proposal())->setAuthor(author: $author)->setProposalForm(proposalForm: $form)->setTitle(title: 'Response visibility')->setBody(body: 'Public content')->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
        } else {
            $form = $this->em->getRepository(Questionnaire::class)->findOneBy(criteria: []);
            $contribution = (new Reply())->setAuthor(author: $author)->setQuestionnaire(questionnaire: $form)->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
        }
        $this->em->persist($contribution);
        foreach (['public' => [false, false], 'private' => [true, false], 'hidden' => [false, true]] as $label => [$private, $hidden]) {
            $question = (new SimpleQuestion())->setTitle(title: 'Visibility ' . $label)->setType(type: 'text')->setPrivate(private: $private)->setHidden(hidden: $hidden)->setRequired(required: false);
            $association = (new QuestionnaireAbstractQuestion())->setQuestion(question: $question)->setPosition(position: 100 + \count(value: $form->getQuestions()));
            if ($form instanceof ProposalForm) {
                $association->setProposalForm(proposalForm: $form);
            } else {
                $association->setQuestionnaire(questionnaire: $form);
            }
            $form->addQuestion($association);
            $response = (new ValueResponse())->setUser(user: $author)->setQuestion(question: $question)->setValue('Answer ' . $label);
            if ($contribution instanceof Proposal) {
                $response->setProposal($contribution);
            } else {
                $response->setReply($contribution);
            }
            $this->em->persist($association);
            $this->em->persist($response);
        }
        $this->em->flush();

        return $contribution;
    }

    /** @param list<string> $expected */
    protected function assertVisibleResponses(string $type, string $id, array $expected): void
    {
        $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { ... on ' . $type . ' { responses { question { title } ... on ValueResponse { value } } } } }', variables: ['id' => GlobalId::toGlobalId(type: $type, id: $id)]);
        self::assertNotNull($result['node']);
        $visible = [];
        foreach ($result['node']['responses'] as $response) {
            if (str_starts_with(haystack: (string) $response['question']['title'], needle: 'Visibility ')) {
                $visible[] = $response['value'];
            }
        }
        self::assertSame($expected, $visible);
    }
}
