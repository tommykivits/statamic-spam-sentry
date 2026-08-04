<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Support;

use Illuminate\Support\Facades\Cache;
use Tommykivits\SpamSentry\Contracts\IpReputationCache;

use function hash;
use function is_bool;
use function sprintf;

final readonly class CacheIpReputationCache implements IpReputationCache
{
    public function __construct(
        private int $ttlInDays = 28,
    ) {
    }

    public function find(string $ip): ?bool
    {
        $value = Cache::get($this->key($ip));

        // Cache::get() returns null for a genuine miss, so we can't just check
        // is_bool() here: false ("not spam, but checked") is a valid, meaningful
        // cached value and must be distinguished from "never checked".
        return is_bool($value) ? $value : null;
    }

    public function put(string $ip, bool $isSpam): void
    {
        Cache::put($this->key($ip), $isSpam, now()->addDays($this->ttlInDays));
    }

    private function key(string $ip): string
    {
        return sprintf('spam-sentry:ip:%s', hash('sha256', $ip));
    }
}
