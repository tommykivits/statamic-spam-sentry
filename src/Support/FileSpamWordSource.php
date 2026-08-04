<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Support;

use Tommykivits\SpamSentry\Contracts\SettingsRepository;
use Tommykivits\SpamSentry\Contracts\SpamWordSource;

use function collect;
use function in_array;
use function is_array;
use function is_string;
use function storage_path;

final readonly class FileSpamWordSource implements SpamWordSource
{
    public function __construct(
        private SettingsRepository $settings,
        private ?string $path = null,
    ) {
    }

    /**
     * @return list<string>
     */
    public function words(): array
    {
        return once(function (): array {
            /** @var list<string> $words */
            $words = require($this->path ?? storage_path('spamsentry/spam-words.php'));

            $blacklist = $this->settings->get('blacklist');
            $whitelist = $this->settings->get('whitelist');

            $customWords = is_array($blacklist) ? $blacklist : [];
            $allowedWords = is_array($whitelist) ? $whitelist : [];

            return collect($words)
                ->concat($customWords)
                ->filter(static fn(mixed $word): bool => is_string($word))
                ->reject(static fn(string $word): bool => in_array($word, $allowedWords, true))
                ->unique()
                ->values()
                ->all();
        });
    }
}
