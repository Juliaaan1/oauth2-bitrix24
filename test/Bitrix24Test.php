<?php

declare(strict_types=1);

namespace Juliaaan1\OAuth2\Client\Test;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use Juliaaan1\OAuth2\Client\Provider\Bitrix24;
use Juliaaan1\OAuth2\Client\Provider\Bitrix24ResourceOwner;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Tool\QueryBuilderTrait;
use PHPUnit\Framework\TestCase;

use function PHPUnit\Framework\assertArrayHasKey;
use function PHPUnit\Framework\assertFalse;
use function PHPUnit\Framework\assertNotNull;
use function PHPUnit\Framework\assertSame;
use function PHPUnit\Framework\assertTrue;

final class Bitrix24Test extends TestCase {
    use QueryBuilderTrait;

    private function getProvider(): Bitrix24 {
        return new Bitrix24([
            'clientId' => 'mock_client_id',
            'clientSecret' => 'mockClientSecret',
            'bitrix24domain' => 'mock_bitrix24_domain',
        ]);
    }

    public function testAuthorizationUrl(): void {
        $provider = $this->getProvider();

        $url = $provider->getAuthorizationUrl();
        $uri = \parse_url($url);
        \parse_str($uri['query'], $query);

        assertArrayHasKey('client_id', $query);
        assertArrayHasKey('state', $query);
        assertArrayHasKey('scope', $query);
        assertArrayHasKey('response_type', $query);
        assertArrayHasKey('approval_prompt', $query);
        assertNotNull($provider->getState());
    }

    public function testNoBitrix24Domain(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required parameter "bitrix24domain"');

        new Bitrix24([
            'clientId' => 'mock_client_id',
            'clientSecret' => 'mockClientSecret',
        ]);
    }

    public function testGetAuthorizationUrl(): void {
        $provider = $this->getProvider();
        $url = $provider->getAuthorizationUrl();
        $uri = \parse_url($url);

        assertSame('mock_bitrix24_domain/oauth/authorize/', $uri['path']);
    }

    public function testGetBaseAccessTokenUrl(): void {
        $provider = $this->getProvider();
        $url = $provider->getBaseAccessTokenUrl([]);

        assertSame('https://oauth.bitrix24.tech/oauth/token/', $url);
    }

    public function testGetAccessToken(): void {
        $mockHandler = new MockHandler([
            new Response(
                200,
                ['Content-Type' => 'application/json'],
                <<<JSON
                    {
                      "access_token": "mock_access_token",
                      "client_endpoint": "https://mock.bitrix24.ru/rest/",
                      "domain": "oauth.bitrix24.tech",
                      "expires_in": 3600,
                      "member_id": "mock_member_id",
                      "refresh_token": "mock_refresh_token",
                      "scope": "user_brief",
                      "server_endpoint": "https://oauth.bitrix24.tech/rest/",
                      "status": "T"
                    }
                    JSON,
            ),
        ]);

        $handlerStack = HandlerStack::create($mockHandler);
        $httpClient = new Client(['handler' => $handlerStack]);

        $provider = $this->getProvider();
        $provider->setHttpClient($httpClient);

        $token = $provider->getAccessToken('authorization_code', ['code' => 'mock_authorization_code']);

        assertSame('mock_access_token', $token->getToken());
        assertSame('mock_refresh_token', $token->getRefreshToken());
        assertFalse($token->hasExpired());
    }

    public function testGetUserData(): void {
        $mockHandler = new MockHandler([
            new Response(
                200,
                ['Content-Type' => 'application/json'],
                <<<JSON
                    {
                      "access_token": "mock_access_token",
                      "client_endpoint": "https://mock.bitrix24.ru/rest/",
                      "domain": "oauth.bitrix24.tech",
                      "expires_in": 3600,
                      "member_id": "mock_member_id",
                      "refresh_token": "mock_refresh_token",
                      "scope": "user_brief",
                      "server_endpoint": "https://oauth.bitrix24.tech/rest/",
                      "status": "T"
                    }
                    JSON,
            ),
            new Response(
                200,
                ['Content-Type' => 'application/json'],
                <<<JSON
                    {
                      "result": {
                        "ID": "7",
                        "XML_ID": "736482",
                        "ACTIVE": true,
                        "NAME": "Name",
                        "LAST_NAME": "LastName",
                        "SECOND_NAME": "SecondName",
                        "IS_ONLINE": "Y",
                        "TIME_ZONE": "Europe/Moscow",
                        "TIMESTAMP_X": "14.03.2026 10:35:02",
                        "DATE_REGISTER": "2026-03-14T03:00:00+03:00",
                        "PERSONAL_GENDER": "M",
                        "PERSONAL_BIRTHDAY": "2026-03-14T03:00:00+03:00",
                        "PERSONAL_PHOTO": "https://cdn-ru.bitrix24.ru/path/to/photo.png",
                        "PERSONAL_CITY": "Волгоград",
                        "WORK_POSITION": "Программист",
                        "LAST_ACTIVITY_DATE": "2026-03-14 17:52:07",
                        "UF_EMPLOYMENT_DATE": "2026-03-04T03:00:00+03:00",
                        "UF_DEPARTMENT": [18, 28, 38]  
                      }
                    }
                    JSON,
            ),
        ]);

        $handlerStack = HandlerStack::create($mockHandler);
        $httpClient = new Client(['handler' => $handlerStack]);

        $provider = $this->getProvider();
        $provider->setHttpClient($httpClient);

        $token = $provider->getAccessToken('authorization_code', ['code' => 'mock_authorization_code']);
        /** @var Bitrix24ResourceOwner $user */
        $user = $provider->getResourceOwner($token);

        assertSame(7, $user->getId());
        assertSame('736482', $user->getXmlId());
        assertTrue($user->getActive());
        assertSame('Name', $user->getName());
        assertSame('LastName', $user->getLastName());
        assertSame('SecondName', $user->getSecondName());
        assertTrue($user->getIsOnline());
        assertSame('Europe/Moscow', $user->getTimeZone());
        assertSame('14.03.2026 10:35:02', $user->getTimestampX());
        assertSame('2026-03-14T03:00:00+03:00', $user->getDateRegister());
        assertSame('M', $user->getPersonalGender());
        assertSame('2026-03-14T03:00:00+03:00', $user->getPersonalBirthday());
        assertSame('https://cdn-ru.bitrix24.ru/path/to/photo.png', $user->getPersonalPhoto());
        assertSame('Волгоград', $user->getPersonalCity());
        assertSame('Программист', $user->getWorkPosition());
        assertSame('2026-03-14 17:52:07', $user->getLastActivityDate());
        assertSame('2026-03-04T03:00:00+03:00', $user->getEmploymentDate());
        assertSame([18, 28, 38], $user->getDepartments());
    }

    public function testGetUserData_error(): void {
        $mockHandler = new MockHandler([
            new Response(
                200,
                ['Content-Type' => 'application/json'],
                <<<JSON
                    {
                      "access_token": "mock_access_token",
                      "client_endpoint": "https://mock.bitrix24.ru/rest/",
                      "domain": "oauth.bitrix24.tech",
                      "expires_in": 3600,
                      "member_id": "mock_member_id",
                      "refresh_token": "mock_refresh_token",
                      "scope": "user_brief",
                      "server_endpoint": "https://oauth.bitrix24.tech/rest/",
                      "status": "T"
                    }
                    JSON,
            ),
            new Response(
                200,
                ['Content-Type' => 'application/json'],
                <<<JSON
                    {
                      "error": "ERROR_METHOD_NOT_FOUND",
                      "error_description": "Method not found!"
                    }
                    JSON,
            ),
        ]);

        $handlerStack = HandlerStack::create($mockHandler);
        $httpClient = new Client(['handler' => $handlerStack]);

        $provider = $this->getProvider();
        $provider->setHttpClient($httpClient);

        $token = $provider->getAccessToken('authorization_code', ['code' => 'mock_authorization_code']);

        $this->expectException(IdentityProviderException::class);
        $this->expectExceptionMessage('ERROR_METHOD_NOT_FOUND: Method not found!');
        $provider->getResourceOwner($token);
    }

    public function testGetUserData_errorArray(): void {
        $mockHandler = new MockHandler([
            new Response(
                200,
                ['Content-Type' => 'application/json'],
                <<<JSON
                    {
                      "access_token": "mock_access_token",
                      "client_endpoint": "https://mock.bitrix24.ru/rest/",
                      "domain": "oauth.bitrix24.tech",
                      "expires_in": 3600,
                      "member_id": "mock_member_id",
                      "refresh_token": "mock_refresh_token",
                      "scope": "user_brief",
                      "server_endpoint": "https://oauth.bitrix24.tech/rest/",
                      "status": "T"
                    }
                    JSON,
            ),
            new Response(
                200,
                ['Content-Type' => 'application/json'],
                <<<JSON
                    {
                      "error": {
                        "code": "Error code",
                        "message": "Error message"
                      }
                    }
                    JSON,
            ),
        ]);

        $handlerStack = HandlerStack::create($mockHandler);
        $httpClient = new Client(['handler' => $handlerStack]);

        $provider = $this->getProvider();
        $provider->setHttpClient($httpClient);

        $token = $provider->getAccessToken('authorization_code', ['code' => 'mock_authorization_code']);

        $this->expectException(IdentityProviderException::class);
        $this->expectExceptionMessage('Error code: Error message');
        $provider->getResourceOwner($token);
    }
}
