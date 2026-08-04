<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Services;

use Illuminate\Support\Facades\Log;
use Tommykivits\SpamSentry\Contracts\SpamChecker;
use Tommykivits\SpamSentry\Contracts\SpamWordSource;
use Tommykivits\SpamSentry\Exceptions\SpamFoundException;

use function collect;
use function preg_last_error_msg;
use function preg_match;
use function preg_quote;
use function sprintf;
use function str_starts_with;
use function substr;
use function trim;

final readonly class TextSpamChecker implements SpamChecker
{
    public function __construct(
        private SpamWordSource $words,
    ) {
    }

    /**
     * @throws SpamFoundException
     */
    public function check(string $value): void
    {
        if (trim($value) === '') {
            return;
        }

        foreach ($this->wordPatterns() as $pattern) {
            $match = $this->matchPattern($pattern, $value);
            if ($match !== null) {
                throw new SpamFoundException('word', sprintf('Matched word "%s".', $match));
            }
        }

        foreach ($this->regexPatterns() as $pattern) {
            $match = $this->matchPattern($this->stripRegexPrefix($pattern), $value, $pattern);
            if ($match !== null) {
                throw new SpamFoundException('word', sprintf('Matched pattern "%s".', $pattern));
            }
        }
    }

    /**
     * @return list<string>
     */
    private function wordPatterns(): array
    {
        return once(fn(): array => collect($this->words->words())
            ->reject(fn(string $word): bool => $this->isRegex($word) === true)
            ->chunk(500)
            ->map(
                static fn($words): string => sprintf(
                    '~(%s)~iu',
                    $words->map(static fn(string $word): string => preg_quote($word, '~'))->implode('|'),
                ),
            )
            ->values()
            ->all());
    }

    /**
     * @return list<string>
     */
    private function regexPatterns(): array
    {
        return once(fn(): array => collect($this->words->words())
            ->filter(fn(string $pattern): bool => $this->isRegex($pattern) === true)
            ->values()
            ->all());
    }

    /**
     * Runs $compiledPattern against $value. Invalid patterns (e.g. a malformed
     * `regex:` entry added via the CP blacklist) no longer fail silently: they're
     * logged once and treated as "no match" so a single bad pattern can't take
     * down validation for every submission.
     */
    private function matchPattern(string $compiledPattern, string $value, ?string $originalForLogging = null): ?string
    {
        $result = @preg_match($compiledPattern, $value, $matches);

        if ($result === false) {
            Log::warning('Spam Sentry: invalid regex pattern skipped.', [
                'pattern' => $originalForLogging ?? $compiledPattern,
                'error' => preg_last_error_msg(),
            ]);

            return null;
        }

        if ($result !== 1) {
            return null;
        }

        return $matches[0] ?? null;
    }

    private function isRegex(string $value): bool
    {
        return str_starts_with($value, 'regex:');
    }

    private function stripRegexPrefix(string $value): string
    {
        return substr($value, 6);
    }
}
