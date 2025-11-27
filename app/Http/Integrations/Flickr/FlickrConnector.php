<?php

namespace App\Http\Integrations\Flickr;

use App\Http\Integrations\Flickr\OAuth1\Concerns\OAuth1;
use Saloon\Http\Connector;
use Saloon\Traits\Plugins\AcceptsJson;

class FlickrConnector extends Connector
{
    use OAuth1;
    use AcceptsJson;

    public function __construct(
        ?string $consumerKey = null,
        ?string $consumerSecret = null,
        ?string $callback = null,
        string $signatureMethod = 'HMAC-SHA1',
    ) {
        $this->oAuth1Config(
            consumerKey: $consumerKey ?? config('services.flickr.api_key'),
            consumerSecret: $consumerSecret ?? config('services.flickr.api_secret'),
            callback: $callback ?? config('services.flickr.callback_url'),
            signatureMethod: $signatureMethod,
        );
    }

    public function resolveBaseUrl(): string
    {
        return config('services.flickr.endpoint');
    }

    public function requestTokenEndpoint(): string
    {
        return 'https://www.flickr.com/services/oauth/request_token';
    }

    public function accessTokenEndpoint(): string
    {
        return 'https://www.flickr.com/services/oauth/access_token';
    }

    public function authorizeEndpoint(): string
    {
        return 'https://www.flickr.com/services/oauth/authorize';
    }
}
