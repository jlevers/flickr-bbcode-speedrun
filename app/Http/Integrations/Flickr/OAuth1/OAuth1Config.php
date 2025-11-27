<?php

namespace App\Http\Integrations\Flickr\OAuth1;

final class OAuth1Config
{
    public function __construct(
        public readonly string $consumerKey,
        public readonly string $consumerSecret,
        public readonly ?string $callback = null,
        public ?string $token = null,
        public ?string $tokenSecret = null,
        public readonly string $signatureMethod = 'HMAC-SHA1',
        public readonly string $version = '1.0',
    ) {}

    public function withToken(string $token, string $secret): self
    {
        $c = clone $this;
        $c->token = $token;
        $c->tokenSecret = $secret;

        return $c;
    }
}
