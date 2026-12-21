<?php

namespace Capco\Tests\Authentication\OpenID;

use Capco\UserBundle\Hwi\FeatureChecker;
use Capco\UserBundle\Hwi\OptionsModifierInterface;
use Capco\UserBundle\OpenID\OpenIDResourceOwner;
use GuzzleHttp\Psr7\HttpFactory;
use Http\Client\Common\HttpMethodsClient;
use HWI\Bundle\OAuthBundle\OAuth\RequestDataStorageInterface;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwnerInterface;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use PHPUnit\Framework\MockObject\Exception as MockException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Http\HttpUtils;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Partially mocks the resource owner under test, including its HTTP request and option
 * methods.
 */
final class OpenIDResourceOwnerTest extends TestCase
{
    private ClientInterface&MockObject $httpClientMock;
    private HttpUtils&MockObject $httpUtilsMock;
    private MockObject&OptionsModifierInterface $optionsModifierMock;
    private MockObject&RequestDataStorageInterface $storageMock;
    private FeatureChecker&MockObject $featureCheckerMock;
    private LoggerInterface&MockObject $loggerMock;
    private OpenIDResourceOwner $openIDResourceOwner;
    private false|string $previousInstanceName;

    /**
     * @var array<string, mixed>
     */
    private array $options = [
        'access_token_url' => '',
        'authorization_url' => '',
        'client_id' => '',
        'client_secret' => '',
        'infos_url' => '',
        'logout_url' => '',
    ];

    /**
     * @throws MockException
     */
    protected function setUp(): void
    {
        $this->previousInstanceName = getenv(name: 'SYMFONY_INSTANCE_NAME');

        $this->httpClientMock = $this->createMock(ClientInterface::class);
        $this->httpUtilsMock = $this->createMock(HttpUtils::class);
        $this->optionsModifierMock = $this->createMock(OptionsModifierInterface::class);
        $this->storageMock = $this->createMock(RequestDataStorageInterface::class);
        $this->featureCheckerMock = $this->createMock(FeatureChecker::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->optionsModifierMock->method('modifyOptions')
            ->withAnyParameters()
            ->willReturn($this->options)
        ;

        $this->openIDResourceOwner = $this->createOpenIDResourceOwner(instanceName: 'catp');
    }

    protected function tearDown(): void
    {
        if (false === $this->previousInstanceName) {
            putenv(assignment: 'SYMFONY_INSTANCE_NAME');
        } else {
            putenv(assignment: 'SYMFONY_INSTANCE_NAME=' . $this->previousInstanceName);
        }
    }

    public function testGetUserInformationCompletesMissingClaimsWithIdTokenPayload(): void
    {
        $this->httpClientMock->expects($this->never())->method('sendRequest');

        $userInformation = $this->openIDResourceOwner->getUserInformation(accessToken: [
            'access_token' => $this->generateJwt(payload: [
                'sub' => 'openid_id',
                'given_name' => 'Jean',
            ]),
            'id_token' => $this->generateJwt(payload: [
                'sub' => 'openid_id',
                'given_name' => 'Jeanne',
                'family_name' => 'Michel',
                'other email' => 'jean.michel+other@ca-ts.fr',
            ]),
        ]);

        self::assertInstanceOf(UserResponseInterface::class, $userInformation);
        self::assertInstanceOf(ResourceOwnerInterface::class, $userInformation->getResourceOwner());
        self::assertSame('Jean', $userInformation->getData()['given_name']);
        self::assertSame('Michel', $userInformation->getData()['family_name']);
        self::assertSame('jean.michel+other@ca-ts.fr', $userInformation->getData()['other email']);
    }

    public function testGetUserInformationCompletesMissingClaimsWithIdTokenOutsideCatp(): void
    {
        $resourceOwner = $this->createOpenIDResourceOwner(instanceName: 'capco');

        $this->httpClientMock->expects($this->never())->method('sendRequest');

        $userInformation = $resourceOwner->getUserInformation(accessToken: [
            'access_token' => $this->generateJwt(payload: [
                'sub' => 'openid_id',
                'given_name' => 'Jean',
            ]),
            'id_token' => $this->generateJwt(payload: [
                'sub' => 'openid_id',
                'given_name' => 'Jeanne',
                'family_name' => 'Michel',
                'other email' => 'jean.michel+other@ca-ts.fr',
            ]),
        ]);

        self::assertSame('Jean', $userInformation->getData()['given_name']);
        self::assertSame('Michel', $userInformation->getData()['family_name']);
        self::assertSame('jean.michel+other@ca-ts.fr', $userInformation->getData()['other email']);
    }

    public function testGetUserInformationUsesIdTokenWhenAccessTokenIsOpaque(): void
    {
        $this->httpClientMock->expects($this->never())->method('sendRequest');

        $idToken = $this->generateJwt(payload: [
            'sub' => 'openid_id',
            'other email' => 'jean.michel+other@ca-ts.fr',
        ]);
        $userInformation = $this->openIDResourceOwner->getUserInformation(accessToken: [
            'access_token' => 'opaque-access-token',
            'id_token' => $idToken,
        ]);

        self::assertSame('openid_id', $userInformation->getData()['sub']);
        self::assertSame('jean.michel+other@ca-ts.fr', $userInformation->getData()['other email']);
        self::assertSame($idToken, $userInformation->getAccessToken());
    }

    public function testGetUserInformationUsesAccessTokenWhenIdTokenIsMissing(): void
    {
        $this->httpClientMock->expects($this->never())->method('sendRequest');

        $accessToken = $this->generateJwt(payload: [
            'sub' => 'openid_id',
            'given_name' => 'Jean',
            'family_name' => 'Michel',
        ]);
        $userInformation = $this->openIDResourceOwner->getUserInformation(accessToken: [
            'access_token' => $accessToken,
        ]);

        self::assertSame('Jean', $userInformation->getData()['given_name']);
        self::assertSame('Michel', $userInformation->getData()['family_name']);
        self::assertSame($accessToken, $userInformation->getAccessToken());
    }

    public function testGetUserInformationFallsBackToUserInfoWhenNoTokenPayloadCanBeDecoded(): void
    {
        $responseMock = $this->createMock(ResponseInterface::class);
        $responseMock->method('getBody')->willReturn(json_encode(value: [
            'sub' => 'openid_id',
            'email' => 'openid_user@test.com',
        ]));

        $this->httpClientMock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($responseMock)
        ;

        $userInformation = $this->openIDResourceOwner->getUserInformation(accessToken: [
            'access_token' => 'opaque-access-token',
        ]);

        self::assertSame('openid_id', $userInformation->getData()['sub']);
        self::assertSame('openid_user@test.com', $userInformation->getData()['email']);
    }

    private function createOpenIDResourceOwner(string $instanceName): OpenIDResourceOwner
    {
        putenv(assignment: 'SYMFONY_INSTANCE_NAME=' . $instanceName);

        $httpFactory = new HttpFactory();

        return new OpenIDResourceOwner(
            hwiHttpClient: new HttpMethodsClient(httpClient: $this->httpClientMock, requestFactory: $httpFactory, streamFactory: $httpFactory),
            httpUtils: $this->httpUtilsMock,
            options: $this->options,
            name: 'openid',
            hwiStorage: $this->storageMock,
            optionsModifier: $this->optionsModifierMock,
            featureChecker: $this->featureCheckerMock,
            logger: $this->loggerMock
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function generateJwt(array $payload): string
    {
        return implode(separator: '.', array: [
            base64_encode(string: (string) json_encode(value: ['alg' => 'HS256', 'typ' => 'JWT'])),
            base64_encode(string: (string) json_encode(value: $payload)),
            'signature',
        ]);
    }
}
