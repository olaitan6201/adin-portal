<?php

namespace App\Http\Controllers\Sso;

use Admin9\OidcServer\Http\Controllers\AccessTokenController;
use Admin9\OidcServer\Services\OidcAuthorizationServer;
use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Services\Sso\SsoAuditRecorder;
use Illuminate\Support\Str;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Response;

class PortalAccessTokenController extends AccessTokenController
{
    public function __construct(
        private OidcAuthorizationServer $portalServer,
        private SsoAuditRecorder $audit,
    ) {
        parent::__construct($portalServer);
    }

    public function issueToken(ServerRequestInterface $psrRequest, ResponseInterface $psrResponse): Response
    {
        try {
            return $this->convertResponse($this->portalServer->respondToAccessTokenRequest($psrRequest, $psrResponse));
        } catch (OAuthServerException $exception) {
            $this->recordFailure($psrRequest, $exception);

            return $this->convertResponse($exception->generateHttpResponse($psrResponse));
        }
    }

    private function recordFailure(ServerRequestInterface $psrRequest, OAuthServerException $exception): void
    {
        $error = $exception->getErrorType();
        $outcome = match ($error) {
            'temporarily_unavailable' => SsoAuditOutcome::Unavailable,
            'invalid_grant' => SsoAuditOutcome::Denied,
            default => SsoAuditOutcome::Failure,
        };

        $this->audit->record(
            SsoAuditEventType::TokenExchangeFailed,
            $outcome,
            null,
            $this->clientId($psrRequest),
            $error,
            ['http_status' => $exception->getHttpStatusCode()],
        );
    }

    private function clientId(ServerRequestInterface $psrRequest): ?string
    {
        $body = $psrRequest->getParsedBody();
        $clientId = is_array($body) ? ($body['client_id'] ?? null) : null;

        return is_string($clientId) && Str::isUuid($clientId) ? $clientId : null;
    }
}
