<?php

namespace App\Http\Integrations\Flickr\OAuth1\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasFormBody;

final class GetAccessToken extends Request implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::POST;

    public function __construct(
        protected string $endpointUrl,
        protected array $params // must include oauth_token & oauth_verifier
    ) {}

    public function resolveEndpoint(): string
    {
        return $this->endpointUrl;
    }

    protected function defaultBody(): array
    {
        return $this->params;
    }

    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/x-www-form-urlencoded',
            'Accept' => 'application/x-www-form-urlencoded',
        ];
    }
}
