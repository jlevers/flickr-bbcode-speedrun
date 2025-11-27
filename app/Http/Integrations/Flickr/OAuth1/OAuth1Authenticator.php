<?php

namespace App\Http\Integrations\Flickr\OAuth1;

use Saloon\Contracts\Authenticator;
use Saloon\Http\PendingRequest;
use App\Http\Integrations\Flickr\OAuth1\Support\OAuth1Util;
use App\Http\Integrations\Flickr\OAuth1\Signature\SignatureMethod;
use App\Http\Integrations\Flickr\OAuth1\Signature\HmacSha1Signature;
use App\Http\Integrations\Flickr\OAuth1\Signature\PlainTextSignature;

final class OAuth1Authenticator implements Authenticator
{
    public function __construct(
        private OAuth1Config $config,
        private ?SignatureMethod $method = null
    ) {
        $this->method ??= match (strtoupper($this->config->signatureMethod)) {
            'PLAINTEXT' => new PlainTextSignature(),
            default     => new HmacSha1Signature(),
        };
    }

    public function set(PendingRequest $pendingRequest): void
    {
        // Method + URL
        $httpMethod = strtoupper($pendingRequest->getMethod()->value);
        $url = (string) $pendingRequest->getUrl();

        // Query params from URL + pending request store
        $queryParams = OAuth1Util::parseQueryParams($url);
        $explicitQuery = $pendingRequest->query()->all();
        foreach ($explicitQuery as $key => $value) {
            if (array_key_exists($key, $queryParams)) {
                $queryParams[$key] = array_merge((array) $queryParams[$key], (array) $value);
            } else {
                $queryParams[$key] = $value;
            }
        }

        // Body params ONLY if x-www-form-urlencoded (OAuth1 rule)
        $bodyParams = [];
        $contentType = $pendingRequest->headers()->get('Content-Type');
        if ($contentType && str_starts_with(strtolower($contentType), 'application/x-www-form-urlencoded')) {
            $bodyParams = (array) $pendingRequest->body()->all();
        }

        // OAuth params (no oauth_signature yet)
        $oauth = [
            'oauth_consumer_key' => $this->config->consumerKey,
            'oauth_nonce' => OAuth1Util::nonce(),
            'oauth_signature_method' => $this->method->name(),
            'oauth_timestamp' => OAuth1Util::timestamp(),
            'oauth_version' => $this->config->version,
        ];

        if ($this->config->token) {
            $oauth['oauth_token'] = $this->config->token;
        }
        // oauth_callback is only needed when obtaining request tokens (no oauth_token yet)
        if ($this->config->callback && $this->config->token === null) {
            $oauth['oauth_callback'] = $this->config->callback;
        }

        // Base string
        $allParams  = array_merge($queryParams, $bodyParams, $oauth);
        unset($allParams['oauth_signature']);
        $normalized = OAuth1Util::normalizeParameters($allParams);
        $baseString = OAuth1Util::baseString($httpMethod, $url, $normalized);
        $signature  = $this->method->sign($baseString, $this->config->consumerSecret, $this->config->tokenSecret);

        // Header
        $oauth['oauth_signature'] = $signature;
        $header = 'OAuth ' . implode(', ', array_map(
            static fn($k, $v) => OAuth1Util::encode($k) . '="' . OAuth1Util::encode((string)$v) . '"',
            array_keys($oauth), array_values($oauth)
        ));

        $pendingRequest->headers()->add('Authorization', $header);
    }

    public function config(): OAuth1Config
    {
        return $this->config;
    }
}
