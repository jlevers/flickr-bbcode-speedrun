<?php

namespace App\Http\Integrations\Flickr\OAuth1;

final class TemporaryCredentials
{
    public function __construct(
        public readonly string $oauthToken,
        public readonly string $oauthTokenSecret,
        public readonly bool $callbackConfirmed = true,
        public readonly array $raw = [],
    ) {}

    public static function fromQueryString(string $body): self
    {
        parse_str($body, $out);

        return new self(
            $out['oauth_token'] ?? '',
            $out['oauth_token_secret'] ?? '',
            filter_var($out['oauth_callback_confirmed'] ?? 'true', FILTER_VALIDATE_BOOL),
            $out
        );
    }
}
