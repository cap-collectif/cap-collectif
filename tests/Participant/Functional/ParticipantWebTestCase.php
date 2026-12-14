<?php

namespace Capco\Tests\Participant\Functional;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Fetcher\SmsProviderFetcher;
use Capco\AppBundle\Helper\Interfaces\SmsProviderInterface;
use Capco\Tests\UserBundle\Functional\AccountWebTestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class ParticipantWebTestCase extends AccountWebTestCase
{
    /** @var MockObject&SmsProviderInterface */
    protected SmsProviderInterface $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = $this->createMock(SmsProviderInterface::class);
        $fetcher = $this->createStub(SmsProviderFetcher::class);
        $fetcher->method('fetch')->willReturn($this->provider);
        self::getContainer()->set(id: SmsProviderFetcher::class, service: $fetcher);
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    protected function request(string $method, string $uri, array $parameters = [], array $files = [], array $server = [], ?string $content = null): void
    {
        // HTTP actions must load persisted relations, not stale setup collections.
        $this->em->clear();
        parent::request(method: $method, uri: $uri, parameters: $parameters, files: $files, server: $server, content: $content);
    }

    protected function participationCookies(Participant $participant): void
    {
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: base64_encode(string: $participant->getToken()), expires: null, path: '/', domain: 'capco.test', secure: true));
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoAnonReply', value: 'replies-present', expires: null, path: '/', domain: 'capco.test', secure: true));
    }

    /** @return array<string, mixed> */
    protected function confirmPhone(Participant $participant): array
    {
        return $this->graphql(query: 'mutation($input: VerifyParticipantPhoneNumberInput!) { verifyParticipantPhoneNumber(input: $input) { errorCode reconciliationMode participant { id } } }', variables: ['input' => ['token' => base64_encode(string: $participant->getToken()), 'code' => '123456']])['verifyParticipantPhoneNumber'];
    }

    protected function useSmsProviderFor(string $mutationClass): void
    {
        $container = self::getContainer();
        $kernel = $container->get(id: 'kernel');
        $providerKernel = $this->createStub(KernelInterface::class);
        $providerKernel->method('getEnvironment')->willReturn('prod');
        // Only the mutation bypasses the test-mode SMS shortcut; HTTP and SQL stay in test.
        $container->set(id: 'kernel', service: $providerKernel);

        try {
            $container->get(id: $mutationClass);
        } finally {
            $container->set(id: 'kernel', service: $kernel);
        }
    }
}
