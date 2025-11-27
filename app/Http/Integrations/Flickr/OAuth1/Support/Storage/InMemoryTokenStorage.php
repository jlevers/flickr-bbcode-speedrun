<?php

namespace App\Http\Integrations\Flickr\OAuth1\Support\Storage;

final class InMemoryTokenStorage implements OAuth1TokenStorage
{
    private ?array $data = null;

    public function get(): ?array
    {
        return $this->data;
    }

    public function set(string $token, string $secret): void
    {
        $this->data = ['token' => $token, 'secret' => $secret];
    }

    public function clear(): void
    {
        $this->data = null;
    }
}
