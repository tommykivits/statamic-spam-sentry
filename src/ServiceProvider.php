<?php

declare(strict_types=1);

namespace Tommykivits\SpamSentry;

use Statamic\Events\FormSubmitted;
use Statamic\Facades\Addon;
use Statamic\Facades\Utility;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Statamic;
use Tommykivits\SpamSentry\Contracts\IpReputationCache;
use Tommykivits\SpamSentry\Contracts\SettingsRepository;
use Tommykivits\SpamSentry\Contracts\SpamLogStore;
use Tommykivits\SpamSentry\Contracts\SpamWordSource;
use Tommykivits\SpamSentry\Listeners\CheckSubmissionForBannedIp;
use Tommykivits\SpamSentry\Support\CacheIpReputationCache;
use Tommykivits\SpamSentry\Support\FileSpamLogStore;
use Tommykivits\SpamSentry\Support\FileSpamWordSource;

final class ServiceProvider extends AddonServiceProvider
{
    /**
     * @var array<string, array<string>>
     */
    protected $listen = [
        FormSubmitted::class => [
            CheckSubmissionForBannedIp::class,
        ],
    ];

    /**
     * @var array<string, array<string, string>>
     */
    protected $vite = [
        'input' => [
            'resources/js/addon.js',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    public function register(): void
    {
        $this->app->bind(
            SettingsRepository::class,
            static fn(): SettingsRepository => new class implements SettingsRepository {
                public function get(string $key, mixed $default = null): mixed
                {
                    return Addon::get('tommykivits/statamic-spam-sentry')->settings()->get($key, $default);
                }
            },
        );

        $this->app->bind(SpamWordSource::class, FileSpamWordSource::class);

        $this->app->bind(
            IpReputationCache::class,
            static fn($app): CacheIpReputationCache => new CacheIpReputationCache(
                ttlInDays: (int) $app['config']->get('spam-sentry.abuseip.cache_days', 28),
            ),
        );

        $this->app->bind(
            SpamLogStore::class,
            static fn($app): FileSpamLogStore => new FileSpamLogStore(
                path: storage_path('spamsentry/log.jsonl'),
                maxEntries: (int) $app['config']->get('spam-sentry.log.max_entries', 500),
            ),
        );
    }

    public function bootAddon(): void
    {
        $this->publishes([
            __DIR__ . '/../resources/lang' => resource_path('lang/vendor/spamsentry'),
            __DIR__ . '/../resources/spam-words.php' => storage_path('spamsentry/spam-words.php'),
            __DIR__ . '/../config/spam-sentry.php' => config_path('spam-sentry.php'),
        ], 'spam-sentry');

        $this->mergeConfigFrom(__DIR__ . '/../config/spam-sentry.php', 'spam-sentry');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'spam-sentry');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'spam-sentry');

        Statamic::afterInstalled(static fn($command) => $command->call('vendor:publish', [
            '--tag' => 'spam-sentry',
            '--force' => true,
        ]));

        Utility::extend(function (): void {
            Utility::register('spam-sentry-log')
                ->inertia('spam-sentry::SpamLog', fn(): array => [
                    'entries' => $this->app->make(SpamLogStore::class)->recent(100),
                ])
                ->icon('book-next-page')
                ->title('Spam Sentry Log')
                ->navTitle('Spam Sentry')
                ->description('Recently blocked submissions (word and IP matches).');
        });
    }
}
