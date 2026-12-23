<?php

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\FeatureFlags\FeatureFlagsAwareTest;
use Capco\Tests\FeatureFlags\FeatureFlagsTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Type\ExtensibleSchema;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Overblog\GraphQLBundle\Request\Executor;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP responses across kernel resets and error masking with a controlled failing schema field.
 */
class GraphQLExecutionTest extends WebTestCase implements FeatureFlagsAwareTest
{
    use FeatureFlagsTrait;

    public static function featureFlagOverrides(): array
    {
        return [Manager::public_api => true];
    }

    public function testGraphQLRemainsAvailableAcrossRequestsWithTheSameKernel(): void
    {
        $client = self::createClient(options: ['debug' => true]);
        $client->disableReboot();
        $id = GlobalId::toGlobalId(type: 'User', id: 'user1');

        foreach (['internal', 'dev', 'public', 'preview', 'internal'] as $schema) {
            $path = 'preview' === $schema ? '/graphql' : '/graphql/' . $schema;
            $client->request(method: 'POST', uri: 'https://capco.test' . $path, server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'preview' === $schema ? 'application/vnd.cap-collectif.preview+json' : 'application/json',
            ], content: json_encode(value: [
                'query' => 'query($ids: [ID!]!) { nodes(ids: $ids) { id __typename } }',
                'variables' => ['ids' => [$id]],
            ], flags: \JSON_THROW_ON_ERROR));

            self::assertResponseIsSuccessful();
            $result = json_decode(json: (string) $client->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
            self::assertSame(['nodes' => [['id' => $id, '__typename' => 'User']]], $result['data']);
            self::assertArrayNotHasKey('errors', $result);
        }
    }

    public function testUnexpectedExceptionDoesNotExposeItsMessage(): void
    {
        $client = self::createClient(options: ['debug' => false]);
        $executor = self::getContainer()->get(id: Executor::class);
        \assert(assertion: $executor instanceof Executor);
        $executor->addSchema(name: 'internal', schema: new ExtensibleSchema(config: ['query' => new ObjectType(config: [
            'name' => 'Query',
            'fields' => ['save' => [
                'type' => Type::string(),
                'resolve' => static fn () => throw new \RuntimeException(message: 'Private database details.'),
            ]],
        ])]));

        $client->request(method: 'POST', uri: 'https://capco.test/graphql/internal', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode(value: ['query' => '{ save }'], flags: \JSON_THROW_ON_ERROR));

        self::assertResponseIsSuccessful();
        $result = json_decode(json: (string) $client->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['save' => null], $result['data']);
        self::assertSame([
            ['message' => 'Internal server Error', 'locations' => [['line' => 1, 'column' => 3]], 'path' => ['save']],
        ], $result['errors']);
    }

    public function testSchemaCachesDoNotRetainAuthenticatedUserData(): void
    {
        $client = self::createClient(options: ['debug' => true]);
        $client->disableReboot();
        $superAdmin = self::getContainer()->get(id: UserRepository::class)->find('user1');
        \assert(assertion: $superAdmin instanceof User);
        $client->loginUser(user: $superAdmin);
        $query = json_encode(value: [
            'query' => 'query($id: ID!) { node(id: $id) { ... on User { email } } }',
            'variables' => ['id' => GlobalId::toGlobalId(type: 'User', id: $superAdmin->getId())],
        ], flags: \JSON_THROW_ON_ERROR);

        foreach ([true, false] as $authenticated) {
            $client->request(method: 'POST', uri: 'https://capco.test/graphql/internal', server: [
                'CONTENT_TYPE' => 'application/json',
            ], content: $query);

            self::assertResponseIsSuccessful();
            $result = json_decode(json: (string) $client->getResponse()->getContent(), associative: true, flags: \JSON_THROW_ON_ERROR);
            self::assertSame($authenticated ? $superAdmin->getEmail() : null, $result['data']['node']['email']);
            self::assertArrayNotHasKey('errors', $result);
            if ($authenticated) {
                $client->request(method: 'GET', uri: 'https://capco.test/logout');
            }
        }
    }
}
