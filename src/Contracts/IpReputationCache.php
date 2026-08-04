<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Contracts;

interface IpReputationCache
{
    /**
     * Returns the cached verdict for the given IP, or `null` when nothing
     * is cached yet (i.e. a genuine cache miss, not "not spam").
     */
    public function find(string $ip): ?bool;

    public function put(string $ip, bool $isSpam): void;
}
