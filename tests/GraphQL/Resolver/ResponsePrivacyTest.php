<?php

namespace Capco\Tests\GraphQL\Resolver;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalAnalyst;
use Capco\AppBundle\Entity\ProposalEvaluation;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\PublicApiToken;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises raw and global response IDs over HTTP for anonymous, owner, analyst and administrator identities.
 */
final class ResponsePrivacyTest extends IdentityWebTestCase
{
    private ?string $apiToken = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setFeature(feature: 'public_api', enabled: true);
    }

    /** @dataProvider responses */
    public function testDirectReadsRespectResponsePermissions(string $source, bool $private, bool $hidden): void
    {
        $owner = $this->account();
        $analyst = $this->account();
        $question = (new SimpleQuestion())->setTitle(title: 'Response access')->setType(type: 0)->setPrivate(private: $private)->setHidden(hidden: $hidden);
        $response = (new ValueResponse())->setQuestion(question: $question)->setValue('SYNTHETIC_RESPONSE');
        $proposal = null;
        $hasProposal = \in_array(needle: $source, haystack: ['proposal', 'analysis', 'evaluation'], strict: true);
        if ($hasProposal) {
            $proposal = (new Proposal())->setTitle(title: 'Response access')->setProposalForm(proposalForm: $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []))->setAuthor(author: $owner)->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
            $assignment = new ProposalAnalyst(proposal: $proposal, analyst: $analyst);
            $proposal->addProposalAnalyst(proposalAnalyst: $assignment);
            $this->em->persist($proposal);
            $this->em->persist($assignment);
            if ('analysis' === $source) {
                $analysis = (new ProposalAnalysis())->setProposal(proposal: $proposal)->setUpdatedBy(updatedBy: $owner);
                $response->setAnalysis($analysis);
                $this->em->persist($analysis);
            } elseif ('evaluation' === $source) {
                $evaluation = (new ProposalEvaluation())->setProposal(proposal: $proposal);
                $proposal->setProposalEvaluation(proposalEvaluation: $evaluation);
                $response->setProposalEvaluation($evaluation);
                $this->em->persist($evaluation);
            } else {
                $response->setProposal($proposal);
            }
        } elseif ('profile' === $source) {
            $response->setUser($owner);
        }
        $this->em->persist($question);
        $this->em->persist($response);
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $this->em->flush();

        foreach (['anonymous' => null, 'other' => $this->account(), 'owner' => $owner, 'analyst' => $analyst, 'admin' => $admin] as $role => $viewer) {
            if ($viewer) {
                $this->login(email: $viewer->getEmail());
                $this->apiToken = bin2hex(string: random_bytes(length: 16));
                $this->em->persist(new PublicApiToken(user: $this->em->find(className: User::class, id: $viewer->getId()), value: $this->apiToken));
                $this->em->flush();
            }
            $allowed = 'admin' === $role || ('analyst' === $role && $hasProposal)
                || ('orphan' !== $source && 'analysis' !== $source && !$hidden
                    && (!$private || ('owner' === $role && 'evaluation' !== $source)));
            $this->assertDirectAccess(response: $response, allowed: $allowed);
            if ('evaluation' === $source) {
                self::assertNotNull($proposal);
                $result = $this->graphql(query: 'query($id:ID!){node(id:$id){...on Proposal{evaluation{responses{question{title} ...on ValueResponse{value}}}}}}', variables: ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId())]);
                $responses = array_values(array: array_filter(array: $result['node']['evaluation']['responses'], callback: static fn (array $answer) => 'Response access' === $answer['question']['title']));
                self::assertSame($allowed ? [['question' => ['title' => 'Response access'], 'value' => 'SYNTHETIC_RESPONSE']] : [], $responses);
            }
            if ($viewer) {
                $this->logout();
                $this->apiToken = null;
            }
        }
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public static function responses(): iterable
    {
        foreach (['proposal', 'profile', 'evaluation'] as $source) {
            yield $source . ' private' => [$source, true, false];

            yield $source . ' hidden' => [$source, false, true];

            yield $source . ' public' => [$source, false, false];
        }

        yield 'analysis with a public question' => ['analysis', false, false];

        yield 'orphan' => ['orphan', false, false];
    }

    public function testParticipantIdentityAndSignedInPrecedence(): void
    {
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 16)));
        $proposal = (new Proposal())->setTitle(title: 'Participant response')->setProposalForm(proposalForm: $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []))->setParticipant(participant: $participant);
        $question = (new SimpleQuestion())->setTitle(title: 'Private response')->setType(type: 0)->setPrivate(private: true);
        $response = (new ValueResponse())->setQuestion(question: $question)->setProposal(proposal: $proposal)->setValue('SYNTHETIC_RESPONSE');
        foreach ([$participant, $proposal, $question, $response] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->assertDirectAccess(response: $response, allowed: false);
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: base64_encode(string: $participant->getToken())));
        $this->assertDirectAccess(response: $response, allowed: true);
        $viewer = $this->account();
        $this->login(email: $viewer->getEmail());
        $this->apiToken = bin2hex(string: random_bytes(length: 16));
        $this->em->persist(new PublicApiToken(user: $this->em->find(className: User::class, id: $viewer->getId()), value: $this->apiToken));
        $this->em->flush();
        $this->assertDirectAccess(response: $response, allowed: false);
    }

    public function testEmptyPrivateResponsesRetainTheirParentPermissions(): void
    {
        $owner = $this->account();
        $form = $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []);
        $proposal = (new Proposal())->setTitle(title: 'Unanswered questions')->setProposalForm(proposalForm: $form)->setAuthor(author: $owner)->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
        $question = (new SimpleQuestion())->setTitle(title: 'Empty private response')->setType(type: 0)->setPrivate(private: true);
        $association = (new QuestionnaireAbstractQuestion())->setQuestion(question: $question)->setProposalForm(proposalForm: $form)->setPosition(position: 1000);
        $form->addQuestion($association);
        $this->em->persist($proposal);
        $this->em->persist($association);
        $apiToken = bin2hex(string: random_bytes(length: 16));
        $this->em->persist(new PublicApiToken(user: $owner, value: $apiToken));
        $this->em->flush();
        $this->login(email: $owner->getEmail());
        foreach (['internal', 'preview'] as $schema) {
            $this->browser->request(method: 'POST', uri: 'preview' === $schema ? '/graphql' : '/graphql/internal', parameters: [], files: [], server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'preview' === $schema ? 'application/vnd.cap-collectif.preview+json' : 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $apiToken,
            ], content: json_encode(value: ['query' => 'query($id:ID!){node(id:$id){...on Proposal{responses{question{title} ...on ValueResponse{value formattedValue}}}}}', 'variables' => ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId())]], flags: \JSON_THROW_ON_ERROR));
            self::assertResponseStatusCodeSame(expectedCode: 200);
            $result = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
            self::assertArrayNotHasKey('errors', $result, json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
            self::assertArrayNotHasKey('warnings', $result['extensions'] ?? []);
            $responses = array_values(array: array_filter(array: $result['data']['node']['responses'], callback: static fn (array $response) => 'Empty private response' === $response['question']['title']));
            self::assertSame([['question' => ['title' => 'Empty private response'], 'value' => null, 'formattedValue' => null]], $responses);
        }
    }

    /** @param array<string, mixed> $options */
    protected static function createKernel(array $options = []): KernelInterface
    {
        // Debug validation reloads schema types and can hide stale state between API requests.
        $options['debug'] = false;

        return parent::createKernel(options: $options);
    }

    private function assertDirectAccess(ValueResponse $response, bool $allowed): void
    {
        $id = GlobalId::toGlobalId(type: 'ValueResponse', id: $response->getId());
        $query = 'query($id:ID!,$raw:ID!,$ids:[ID!]!){global:node(id:$id){...on ValueResponse{value formattedValue}}raw:node(id:$raw){...on ValueResponse{value formattedValue}}nodes(ids:$ids){...on ValueResponse{value formattedValue}}}';
        foreach (['internal', 'dev'] as $schema) {
            $this->browser->jsonRequest(method: 'POST', uri: '/graphql/' . $schema, parameters: ['query' => $query, 'variables' => ['id' => $id, 'raw' => $response->getId(), 'ids' => [$id, $response->getId()]]]);
            self::assertResponseStatusCodeSame(expectedCode: 200);
            $result = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
            self::assertArrayNotHasKey('errors', $result, json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
            foreach ([$result['data']['global'], $result['data']['raw'], ...$result['data']['nodes']] as $node) {
                self::assertSame($allowed ? ['value' => 'SYNTHETIC_RESPONSE', 'formattedValue' => 'SYNTHETIC_RESPONSE'] : null, $node);
            }
        }
        if (!$allowed) {
            foreach (['public', 'preview'] as $schema) {
                $this->browser->request(method: 'POST', uri: 'preview' === $schema ? '/graphql' : '/graphql/public', parameters: [], files: [], server: [
                    'CONTENT_TYPE' => 'application/json',
                    'HTTP_ACCEPT' => 'preview' === $schema ? 'application/vnd.cap-collectif.preview+json' : 'application/json',
                    ...($this->apiToken ? ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->apiToken] : []),
                ], content: json_encode(value: ['query' => 'query($ids:[ID!]!){nodes(ids:$ids){id}}', 'variables' => ['ids' => [$id, $response->getId()]]], flags: \JSON_THROW_ON_ERROR));
                self::assertResponseStatusCodeSame(expectedCode: 200);
                $result = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
                self::assertArrayNotHasKey('errors', $result, json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
                self::assertSame([null, null], $result['data']['nodes']);
            }
        }
    }
}
