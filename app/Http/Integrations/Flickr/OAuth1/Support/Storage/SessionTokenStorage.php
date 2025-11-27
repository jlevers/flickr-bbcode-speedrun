<?php

namespace App\Http\Integrations\Flickr\OAuth1\Support\Storage;

use Illuminate\Contracts\Session\Session as SessionContract;

final class SessionTokenStorage implements OAuth1TokenStorage
{
    public function __construct(
        private SessionContract $session,
        private string $key = 'oauth1.token',
    ) {}

    public function get(): ?array
    {
        $value = $this->session->get($this->key);

        return is_array($value) ? $value : null;
    }

    public function set(string $token, string $secret): void
    {
        $this->session->put($this->key, [
            'token'  => $token,
            'secret' => $secret,
        ]);
    }

    public function clear(): void
    {
        $this->session->forget($this->key);
    }
}
