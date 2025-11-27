<?php

namespace App\Http\Integrations\Flickr\OAuth1\Support\Storage;

interface OAuth1TokenStorage
{
    public function get(): ?array;                   // ['token' => '...', 'secret' => '...'] or null

    public function set(string $token, string $secret): void;

    public function clear(): void;
}
