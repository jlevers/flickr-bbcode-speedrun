<?php

namespace App\Http\Integrations\Flickr\OAuth1\Signature;

final class PlainTextSignature implements SignatureMethod
{
    public function sign(string $baseString, string $consumerSecret, ?string $tokenSecret): string
    {
        return rawurlencode($consumerSecret).'&'.rawurlencode($tokenSecret ?? '');
    }

    public function name(): string
    {
        return 'PLAINTEXT';
    }
}
