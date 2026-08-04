<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Tommykivits\SpamSentry\Contracts\IpReputationCache;
use Tommykivits\SpamSentry\Contracts\SettingsRepository;
use Tommykivits\SpamSentry\Contracts\SpamCheck;
use Tommykivits\SpamSentry\Exceptions\SpamFoundException;

use function sprintf;

final readonly class IpChecker implements SpamCheck
{
    public function __construct(
        private SettingsRepository $settings,
        private IpReputationCache $cache,
    ) {
    }

    /**
     * @throws SpamFoundException
     */
    public function check(string $value): void
    {
        $cached = $this->cache->find($value);
        if ($cached !== null) {
            if ($cached === true) {
                throw new SpamFoundException('IP', sprintf('Matched IP-Adress "%s"', $value));
            }

            return;
        }

        if ($this->abuseIpDbEnabled() === false) {
            return;
        }

        $apiKey = config()->string('spam-sentry.abuseip.key');
        if ($apiKey === '') {
            return;
        }

        $isSpam = $this->lookUp($value, $apiKey);
        if ($isSpam === null) {
            // Lookup failed (network/API error): don't cache, don't block, try again next time.
            return;
        }

        $this->cache->put($value, $isSpam);
        if ($isSpam === true) {
            throw new SpamFoundException('IP', sprintf('Matched IP-Adress "%s"', $value));
        }
    }

    /**
     * `abuseipdb_enabled` is a toggle field, so it's always a genuine boolean —
     * never an empty string. Comparing against `''` (as before) meant this
     * setting was effectively ignored.
     */
    private function abuseIpDbEnabled(): bool
    {
        return $this->settings->get('abuseipdb_enabled', false) === true;
    }

    private function lookUp(string $ip, string $apiKey): ?bool
    {
        try {
            $response = Http::acceptJson()
                ->withHeader('Key', $apiKey)
                ->get('https://api.abuseipdb.com/api/v2/check', ['ipAddress' => $ip, 'maxAgeInDays' => 90])
                ->throw();
        } catch (ConnectionException | RequestException) {
            return null;
        }

        return $this->isAbusive($response);
    }

    private function isAbusive(Response $response): bool
    {
        $score = (int) Arr::get($response->json(), 'data.abuseConfidenceScore', 0);
        $threshold = (int) $this->settings->get('abuseipdb_confidence_score', 90);

        return $score >= $threshold;
    }
}
