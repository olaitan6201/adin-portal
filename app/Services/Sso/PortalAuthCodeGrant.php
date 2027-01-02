<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Bridge\AuthCodeGrant;
use Admin9\OidcServer\Services\TokenConsumption;
use App\Enums\Sso\StudentEligibilityStatus;
use App\Models\User;
use DateInterval;
use DateTimeImmutable;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Exception\UniqueTokenIdentifierConstraintViolationException;

class PortalAuthCodeGrant extends AuthCodeGrant
{
    protected function issueAccessToken(
        DateInterval $accessTokenTTL,
        ClientEntityInterface $client,
        $userIdentifier,
        array $scopes = [],
    ): AccessTokenEntityInterface {
        $payload = request()->attributes->get('oidc.code_payload');
        if (! is_array($payload)) {
            throw OAuthServerException::invalidGrant('Missing authorization code context.');
        }
        app(TokenConsumption::class)->consume('code', $payload);

        $userModel = config('oidc-server.user_model');
        $user = is_string($userModel) ? $userModel::find($userIdentifier) : null;
        if (! $user instanceof User) {
            throw OAuthServerException::invalidGrant('Student eligibility is no longer approved.');
        }

        $authenticatedAt = (int) ($payload['oidc']['authentication']['auth_time'] ?? 0);
        if (app(StudentSessionRevocationService::class)->isRevokedAt($user, $authenticatedAt)) {
            throw OAuthServerException::invalidGrant('Student session has been revoked.');
        }

        if (now()->timestamp - $authenticatedAt > app(StudentSessionPolicy::class)->maxAuthenticationAgeSeconds()) {
            throw OAuthServerException::invalidGrant('Student authentication has expired.');
        }

        $eligibility = app(StudentEligibilityService::class)->evaluate($user);
        if ($eligibility->status === StudentEligibilityStatus::Denied) {
            throw OAuthServerException::invalidGrant('Student eligibility is no longer approved.');
        }
        if ($eligibility->status === StudentEligibilityStatus::TemporaryUnavailable) {
            throw new OAuthServerException(
                'Student eligibility is temporarily unavailable.',
                503,
                'temporarily_unavailable',
                503
            );
        }

        $activation = app(ApplicationRolloutPolicy::class)->activateForClient(
            (string) $client->getIdentifier(),
            $eligibility->identity?->cohortId,
        );
        if (! $activation->allowed) {
            throw OAuthServerException::invalidGrant('Student application access is not enabled.');
        }

        $accessToken = $this->accessTokenRepository->getNewToken($client, $scopes, $userIdentifier);
        $accessToken->setExpiryDateTime((new DateTimeImmutable)->add($accessTokenTTL));
        $accessToken->setPrivateKey($this->privateKey);

        $attempts = self::MAX_RANDOM_TOKEN_GENERATION_ATTEMPTS;
        while ($attempts-- > 0) {
            $accessToken->setIdentifier($this->generateUniqueIdentifier());
            try {
                $this->accessTokenRepository->persistNewAccessToken($accessToken);

                return $accessToken;
            } catch (UniqueTokenIdentifierConstraintViolationException $exception) {
                if ($attempts === 0) {
                    throw $exception;
                }
            }
        }

        return $accessToken;
    }

    protected function issueRefreshToken(AccessTokenEntityInterface $accessToken): ?RefreshTokenEntityInterface
    {
        return null;
    }
}
