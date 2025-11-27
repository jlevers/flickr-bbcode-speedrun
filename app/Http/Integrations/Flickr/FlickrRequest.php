<?php
namespace App\Http\Integrations\Flickr;

use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Contracts\Body\HasBody;
use Saloon\Traits\Body\HasFormBody;

/**
 * Generic REST method wrapper.
 *
 * Usage:
 *   new FlickrMethod('flickr.test.echo', ['hello' => 'world']);        // GET
 *   new FlickrMethod('flickr.photos.search', ['tags' => 'sunset']);     // GET
 *   new FlickrMethod('flickr.photos.setMeta', [...], Method::POST);     // POST (form-encoded)
 */
final class FlickrRequest extends Request implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::GET;

    public function __construct(
        protected string $methodName,
        protected array $params = [],
        ?Method $httpMethod = null
    ) {
        if ($httpMethod !== null) {
            $this->method = $httpMethod;
        }
    }

    public function resolveEndpoint(): string
    {
        // Base already includes /rest; return empty to avoid double-appending.
        return '';
    }

    public function defaultQuery(): array
    {
        // Flickr REST defaults
        $base = [
            'method'          => $this->methodName,
            'format'          => 'json',
            'nojsoncallback'  => '1',
        ];

        // For GET: send params as query.
        // For POST: keep query minimal; params go in body (x-www-form-urlencoded).
        return $this->method === Method::GET ? ($base + $this->params) : $base;
    }

    protected function defaultBody(): array
    {
        // For POST methods, Flickr expects application/x-www-form-urlencoded.
        return $this->method === Method::POST ? $this->params : [];
    }

    protected function defaultHeaders(): array
    {
        // Only set form header when POSTing.
        if ($this->method === Method::POST) {
            return ['Content-Type' => 'application/x-www-form-urlencoded'];
        }
        return [];
    }
}
