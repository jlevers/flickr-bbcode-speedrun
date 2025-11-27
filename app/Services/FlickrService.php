<?php

namespace App\Services;

use RuntimeException;
use App\Http\Integrations\Flickr\FlickrConnector;
use App\Http\Integrations\Flickr\FlickrRequest;

class FlickrService
{
    private ?FlickrConnector $connector = null;

    public function __construct(?FlickrConnector $connector = null)
    {
        $this->connector = $connector;
    }

    /**
     * Retrieve the authenticated user's photosets (albums).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPhotosets(): array
    {
        $response = $this->connector()->send(new FlickrRequest('flickr.photosets.getList'));
        $body = $response->json();
        $this->assertOk($body);

        $sets = $body['photosets']['photoset'] ?? [];

        return collect($sets)->map(function (array $set): array {
            return [
                'id' => $set['id'],
                'title' => $set['title']['_content'] ?? 'Untitled',
                'photo_count' => (int) ($set['photos'] ?? 0),
                'primary_photo_id' => $set['primary'] ?? null,
            ];
        })->values()->all();
    }

    /**
     * Load every photo in a photoset along with useful metadata/URLs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function photosInSet(string $photosetId, int $page = 1, int $perPage = 100): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(500, $perPage));

        $extras = [
            'url_q',    // large square / thumbnail
            'url_m',    // small
            'url_z',    // medium large
            'url_b',    // large
            'path_alias',
            'owner_name',
        ];

        $request = new FlickrRequest('flickr.photosets.getPhotos', [
            'photoset_id' => $photosetId,
            'extras' => implode(',', $extras),
            'page' => $page,
            'per_page' => $perPage,
        ]);

        $response = $this->connector()->send($request);
        $body = $response->json();
        $this->assertOk($body);

        $photoset = $body['photoset'] ?? [];
        $photos = $photoset['photo'] ?? [];
        $pagination = [
            'page' => (int) ($photoset['page'] ?? $page),
            'pages' => (int) ($photoset['pages'] ?? 1),
            'per_page' => (int) ($photoset['perpage'] ?? $perPage),
            'total' => (int) ($photoset['total'] ?? 0),
        ];

        $normalized = collect($photos)->map(function (array $photo): array {
            $ownerSlug = $photo['pathalias'] ?? $photo['owner'] ?? 'photos';
            $pageUrl = sprintf('https://www.flickr.com/photos/%s/%s', $ownerSlug, $photo['id']);

            return [
                'id' => $photo['id'],
                'title' => $photo['title'] ?? '',
                'owner' => $photo['ownername'] ?? $photo['owner'] ?? '',
                'thumbnail_url' => $photo['url_q'] ?? $photo['url_m'] ?? null,
                'page_url' => $pageUrl,
                'sizes' => [
                    'thumbnail' => $photo['url_q'] ?? null,
                    'small' => $photo['url_m'] ?? null,
                    'medium' => $photo['url_z'] ?? null,
                    'large' => $photo['url_b'] ?? null,
                ],
            ];
        })->values()->all();

        return [
            'photos' => $normalized,
            'pagination' => $pagination,
        ];
    }

    private function connector(): FlickrConnector
    {
        if ($this->connector === null) {
            $this->connector = new FlickrConnector();
        }

        return $this->connector;
    }

    private function assertOk(array $body): void
    {
        if (($body['stat'] ?? null) !== 'ok') {
            $message = $body['message'] ?? 'Unknown Flickr API error';
            throw new RuntimeException("Flickr API error: {$message}");
        }
    }
}
