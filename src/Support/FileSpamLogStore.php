<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Support;

use DateMalformedStringException;
use Illuminate\Support\Facades\File;
use Random\RandomException;
use Tommykivits\SpamSentry\Contracts\SpamLogStore;
use Tommykivits\SpamSentry\Data\SpamLogRecord;

use function array_filter;
use function array_map;
use function array_reverse;
use function array_slice;
use function array_values;
use function dirname;
use function explode;
use function file_put_contents;
use function implode;
use function json_decode;
use function json_encode;
use function random_int;

use const FILE_APPEND;
use const JSON_UNESCAPED_SLASHES;
use const LOCK_EX;
use const PHP_EOL;

final readonly class FileSpamLogStore implements SpamLogStore
{
    public function __construct(
        private string $path,
        private int $maxEntries = 500,
    ) {
    }

    /**
     * @throws RandomException
     */
    public function record(SpamLogRecord $entry): void
    {
        File::ensureDirectoryExists(dirname($this->path));
        file_put_contents(
            $this->path,
            json_encode($entry->toArray(), JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX,
        );

        // Occasionally trim so the file doesn't grow forever. A random chance
        // avoids paying the cost of a full rewrite on every single submission.
        if (random_int(1, 100) === 1) {
            $this->trim();
        }
    }

    /**
     * @return list<SpamLogRecord>
     * @throws DateMalformedStringException
     */
    public function recent(int $limit = 100): array
    {
        $entries = array_map(
            static fn(string $line): array => SpamLogRecord::fromArray(
                (array) json_decode($line, true)
            )->toArray(),
            array_slice($this->lines(), -$limit),
        );

        return array_reverse($entries);
    }

    private function trim(): void
    {
        $kept = array_slice($this->lines(), -$this->maxEntries);

        file_put_contents($this->path, implode(PHP_EOL, $kept) . PHP_EOL, LOCK_EX);
    }

    /**
     * @return list<string>
     */
    private function lines(): array
    {
        if (File::exists($this->path) === false) {
            return [];
        }

        return array_values(array_filter(explode(PHP_EOL, File::get($this->path))));
    }
}
