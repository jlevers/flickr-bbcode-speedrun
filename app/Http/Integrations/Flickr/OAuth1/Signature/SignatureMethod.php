<?php
namespace App\Http\Integrations\Flickr\OAuth1\Signature;

interface SignatureMethod {
    public function sign(string $baseString, string $consumerSecret, ?string $tokenSecret): string;
    public function name(): string;
}
