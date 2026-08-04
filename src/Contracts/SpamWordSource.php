<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Contracts;

interface SpamWordSource
{
    /**
     * Returns the merged, deduplicated list of spam words and `regex:`-prefixed
     * patterns (base list + blacklist, minus whitelist).
     *
     * @return list<string>
     */
    public function words(): array;
}
