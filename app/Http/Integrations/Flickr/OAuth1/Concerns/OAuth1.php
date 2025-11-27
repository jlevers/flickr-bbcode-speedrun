<?php
namespace App\Http\Integrations\Flickr\OAuth1\Concerns;

use Saloon\Http\Connector;
use RuntimeException;
use App\Http\Integrations\Flickr\OAuth1\OAuth1Config;
use App\Http\Integrations\Flickr\OAuth1\OAuth1Authenticator;
use App\Http\Integrations\Flickr\OAuth1\Requests\GetRequestToken;
use App\Http\Integrations\Flickr\OAuth1\Requests\GetAccessToken;
use App\Http\Integrations\Flickr\OAuth1\Support\Storage\OAuth1TokenStorage;
use App\Http\Integrations\Flickr\OAuth1\TemporaryCredentials;
use App\Http\Integrations\Flickr\OAuth1\AccessToken;
use App\Http\Integrations\Flickr\OAuth1\Support\Storage\CacheTokenStorage;
use App\Http\Integrations\Flickr\OAuth1\Support\Storage\SessionTokenStorage;

trait OAuth1
{
    protected OAuth1TokenStorage $oauth1Storage;
    protected OAuth1Config $oauth1Config;

    abstract public function requestTokenEndpoint(): string;
    abstract public function accessTokenEndpoint(): string;
    abstract public function authorizeEndpoint(): string;

    public function oAuth1Config(
        string $consumerKey,
        string $consumerSecret,
        ?string $callback = null,
        ?OAuth1TokenStorage $storage = null,
        string $signatureMethod = 'HMAC-SHA1',
    ): void {
        $this->oauth1Config  = new OAuth1Config($consumerKey, $consumerSecret, $callback, signatureMethod: $signatureMethod);
        $this->oauth1Storage = $storage ?? (
            app()->isLocal() ? new CacheTokenStorage(cache()->driver()) : new SessionTokenStorage(session()->driver())
        );

        // If we already have an access token, attach authenticator
        if ($pair = $this->oauth1Storage->get()) {
            $this->oauth1Config = $this->oauth1Config->withToken($pair['token'], $pair['secret']);
            /** @var Connector $this */
            $this->authenticate(new OAuth1Authenticator($this->oauth1Config));
        }
    }

    /** Step 1: obtain temporary request token */
    public function oauth1RequestToken(array $extraParams = []): TemporaryCredentials
    {
        /** @var Connector $this */
        $this->authenticate(new OAuth1Authenticator($this->oauth1Config)); // includes callback in header if set

        $resp = $this->send(new GetRequestToken($this->requestTokenEndpoint(), $extraParams));
        $tmp  = TemporaryCredentials::fromQueryString($resp->body());

        // Keep the request token secret around so we can sign the access exchange
        $this->oauth1Config = $this->oauth1Config->withToken($tmp->oauthToken, $tmp->oauthTokenSecret);
        $this->oauth1Storage->set($tmp->oauthToken, $tmp->oauthTokenSecret);
        $this->authenticate(new OAuth1Authenticator($this->oauth1Config));

        return $tmp;
    }

    /** Step 2: user authorization URL */
    public function oauth1AuthorizationUrl(string $oauthToken): string
    {
        $sep = str_contains($this->authorizeEndpoint(), '?') ? '&' : '?';
        return $this->authorizeEndpoint() . $sep . http_build_query(['oauth_token' => $oauthToken]);
    }

    /** Step 3: exchange request token + verifier for access token */
    public function oauth1AccessToken(string $oauthToken, string $oauthVerifier): AccessToken
    {
        /** @var Connector $this */
        // At this point, $this->oauth1Config should already hold request-token + secret (from step 1)
        // Ensure the config has the correct token for this request
        $tokenSecret = $this->oauth1Config->tokenSecret;
        if ($tokenSecret === null && ($stored = $this->oauth1Storage->get())) {
            if (($stored['token'] ?? null) === $oauthToken) {
                $tokenSecret = $stored['secret'] ?? null;
            }
        }
        if ($tokenSecret === null) {
            throw new RuntimeException('Cannot exchange request token without its secret.');
        }
        $this->oauth1Config = $this->oauth1Config->withToken($oauthToken, $tokenSecret);
        $this->authenticate(new OAuth1Authenticator($this->oauth1Config));

        // Only pass oauth_token and oauth_verifier in body; authenticator handles the rest
        $resp = $this->send(new GetAccessToken($this->accessTokenEndpoint(), [
            'oauth_token'    => $oauthToken,
            'oauth_verifier' => $oauthVerifier,
        ]));

        $access = AccessToken::fromQueryString($resp->body());

        // Persist and attach authenticator for subsequent API calls
        $this->oauth1Storage->set($access->oauthToken, $access->oauthTokenSecret);
        $this->oauth1Config = $this->oauth1Config->withToken($access->oauthToken, $access->oauthTokenSecret);
        $this->authenticate(new OAuth1Authenticator($this->oauth1Config));

        return $access;
    }

    /** Clear stored access token (signs out) */
    public function oauth1ClearToken(): void
    {
        $this->oauth1Storage->clear();
        // Keep consumer + callback, drop token
        $this->oauth1Config = new OAuth1Config(
            consumerKey: $this->oauth1Config->consumerKey,
            consumerSecret: $this->oauth1Config->consumerSecret,
            callback: $this->oauth1Config->callback,
            signatureMethod: $this->oauth1Config->signatureMethod,
            version: $this->oauth1Config->version,
        );
    }
}
