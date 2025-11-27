<?php

namespace App\Http\Integrations\Flickr\OAuth1\Support\Storage;

use Illuminate\Contracts\Cache\Repository as CacheRepository;

final class CacheTokenStorage implements OAuth1TokenStorage
{
    public function __construct(
        private CacheRepository $cache,
        private string $key = 'oauth1.token',
        private ?int $ttlSeconds = null,
    ) {}

    public function get(): ?array
    {
        $value = $this->cache->get($this->key);

        return is_array($value) ? $value : null;
    }

    public function set(string $token, string $secret): void
    {
        $payload = [
            'token'  => $token,
            'secret' => $secret,
        ];

        if ($this->ttlSeconds !== null) {
            $this->cache->put($this->key, $payload, $this->ttlSeconds);
        } else {
            $this->cache->forever($this->key, $payload);
        }
    }

    public function clear(): void
    {
        $this->cache->forget($this->key);
    }
}
