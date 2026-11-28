<?php

namespace CageA80\FedEx;

use CageA80\FedEx\Services\Auth\AuthRequest;
use Illuminate\Support\Facades\Cache;

class AuthCacheProvider extends AuthProviderAbstract
{
    public const string CACHE_KEY = 'fedex.token';

    public function getToken(): string
    {
        if ($token = Cache::get(self::CACHE_KEY)) {
            return $token;
        }

        $key = $this->config['key'];
        $secret = $this->config['secret'];

        $service = new AuthRequest($this->config);
        $response = $service->getToken($key, $secret);

        $expiresIn = $response->expiresIn();
        if ($expiresIn !== null && $expiresIn > 10) {
            Cache::add(self::CACHE_KEY, $response->token(), $expiresIn - 10);

            return Cache::get(self::CACHE_KEY) ?? $response->token();
        }

        return $response->token();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
