<?php
namespace App\Http\Integrations\Flickr\OAuth1\Signature;

final class HmacSha1Signature implements SignatureMethod
{
    public function sign(string $baseString, string $consumerSecret, ?string $tokenSecret): string
    {
        $key = rawurlencode($consumerSecret).'&'.rawurlencode($tokenSecret ?? '');

        return base64_encode(hash_hmac('sha1', $baseString, $key, true));
    }

    public function name(): string {
        return 'HMAC-SHA1';
    }
}
