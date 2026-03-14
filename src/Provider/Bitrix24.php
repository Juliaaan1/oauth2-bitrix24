<?php

declare(strict_types=1);

namespace Juliaaan1\OAuth2\Client\Provider;

use InvalidArgumentException;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;

class Bitrix24 extends AbstractProvider {
    use BearerAuthorizationTrait;

    public const string ACCESS_TOKEN_RESOURCE_OWNER_ID = 'user_id';
    protected const string BITRIX24_OAUTH_DOMAIN = 'https://oauth.bitrix24.tech';

    protected readonly string $bitrix24Domain;

    public function __construct(array $options = [], array $collaborators = []) {
        if (!empty($options['bitrix24domain'])) {
            $this->bitrix24Domain = $options['bitrix24domain'];
        } else {
            throw new InvalidArgumentException('Missing required parameter "bitrix24domain"');
        }

        parent::__construct($options, $collaborators);
    }

    public function getBaseAuthorizationUrl(): string {
        return "{$this->bitrix24Domain}/oauth/authorize/";
    }

    public function getBaseAccessTokenUrl(array $params): string {
        return self::BITRIX24_OAUTH_DOMAIN . '/oauth/token/';
    }

    public function getResourceOwnerDetailsUrl(AccessToken $token): string {
        return "{$this->bitrix24Domain}/rest/user.current";
    }

    protected function getDefaultScopes(): array {
        return [];
    }

    protected function checkResponse(ResponseInterface $response, $data): void {
        if (empty($data['error'])) {
            return;
        }

        if (\is_string($data['error'])) {
            $reason = "{$data['error']}: {$data['error_description']}";
        } elseif (\is_array($data['error'])) {
            $reason = "{$data['error']['code']}: {$data['error']['message']}";
        } else {
            $reason = 'Unknown error';
        }

        throw new IdentityProviderException($reason, 0, $response);
    }

    protected function createResourceOwner(array $response, AccessToken $token): Bitrix24ResourceOwner {
        return new Bitrix24ResourceOwner($response);
    }
}
