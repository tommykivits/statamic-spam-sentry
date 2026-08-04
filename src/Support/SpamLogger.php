<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Support;

use Illuminate\Support\Facades\Log;
use Tommykivits\SpamSentry\Contracts\SpamLogEntry;
use Tommykivits\SpamSentry\Contracts\SpamLogStore;
use Tommykivits\SpamSentry\Exceptions\SpamFoundException;

use function now;
use function request;

final readonly class SpamLogger
{
    public function __construct(
        private SpamLogStore $store,
    ) {
    }

    public function log(SpamFoundException $exception): void
    {
        $entry = new SpamLogEntry(
            type: $exception->getType(),
            message: $exception->getMessage(),
            ip: request()->ip(),
            path: request()->path(),
            occurredAt: now()->toDateTimeImmutable(),
        );

        Log::warning('Spam Detected', $entry->toArray());

        $this->store->record($entry);
    }
}
