<?php
namespace App\Http\Integrations\Flickr\OAuth1;

final class AccessToken
{
    public function __construct(
        public readonly string $oauthToken,
        public readonly string $oauthTokenSecret,
        public readonly array $raw = [],
    ) {}

    public static function fromQueryString(string $body): self
    {
        parse_str($body, $out);
        return new self(
            $out['oauth_token'] ?? '',
            $out['oauth_token_secret'] ?? '',
            $out
        );
    }
}
