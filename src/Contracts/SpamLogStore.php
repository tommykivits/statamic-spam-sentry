<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Contracts;

interface SpamLogStore
{
    public function record(SpamLogEntry $entry): void;

    /**
     * Newest first.
     *
     * @return list<SpamLogEntry>
     */
    public function recent(int $limit = 100): array;
}
