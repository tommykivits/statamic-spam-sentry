<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Contracts;

use Tommykivits\SpamSentry\Data\SpamLogRecord;

interface SpamLogStore
{
    public function record(SpamLogRecord $entry): void;

    /**
     * Newest first.
     *
     * @return list<SpamLogRecord>
     */
    public function recent(int $limit = 100): array;
}
