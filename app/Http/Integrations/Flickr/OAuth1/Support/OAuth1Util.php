<?php

namespace App\Http\Integrations\Flickr\OAuth1\Support;

final class OAuth1Util
{
    public static function nonce(int $length = 32): string
    {
        return bin2hex(random_bytes((int) ceil($length / 2)));
    }

    public static function timestamp(): string
    {
        return (string) time();
    }

    public static function encode(string $v): string
    {
        return rawurlencode($v);
    }

    public static function parseQueryParams(string $url): array
    {
        $q = parse_url($url, PHP_URL_QUERY) ?: '';
        if ($q === '') {
            return [];
        }
        $out = [];
        foreach (explode('&', $q) as $kv) {
            if ($kv === '') {
                continue;
            }
            [$k, $v] = array_pad(explode('=', $kv, 2), 2, '');
            $k = urldecode($k);
            $v = urldecode($v);
            $out[$k] = array_key_exists($k, $out) ? array_merge((array) $out[$k], [$v]) : $v;
        }

        return $out;
    }

    public static function normalizeParameters(array $params): string
    {
        $pairs = [];
        foreach ($params as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $vv) {
                    $pairs[] = [self::encode((string) $k), self::encode((string) $vv)];
                }
            } else {
                $pairs[] = [self::encode((string) $k), self::encode((string) ($v ?? ''))];
            }
        }
        usort($pairs, fn ($a, $b) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);

        return implode('&', array_map(fn ($kv) => $kv[0].'='.$kv[1], $pairs));
    }

    public static function baseString(string $method, string $url, string $norm): string
    {
        return strtoupper($method).'&'.self::encode(self::normalizeBaseUrl($url)).'&'.self::encode($norm);
    }

    public static function normalizeBaseUrl(string $url): string
    {
        $p = parse_url($url);
        if ($p === false) {
            return $url;
        }
        $scheme = $p['scheme'] ?? 'http';
        $host = strtolower($p['host'] ?? '');
        $port = $p['port'] ?? null;
        $path = $p['path'] ?? '/';
        $portPart = ($port && ! (($scheme === 'http' && $port == 80) || ($scheme === 'https' && $port == 443))) ? ':'.$port : '';

        return $scheme.'://'.$host.$portPart.($path === '' ? '/' : $path);
    }
}
