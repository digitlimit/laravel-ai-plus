<?php

namespace Digitlimit\AiPlus;

use Digitlimit\AiPlus\Budget\BudgetGuard;
use Digitlimit\AiPlus\Budget\ConfigBudgetLimitResolver;
use Digitlimit\AiPlus\Budget\Period;
use Digitlimit\AiPlus\Contracts\BudgetLimitResolver;
use Digitlimit\AiPlus\Contracts\PriceBook;
use Digitlimit\AiPlus\Contracts\UsageRepository;
use Digitlimit\AiPlus\Listeners\RecordUsage;
use Digitlimit\AiPlus\Pricing\ConfigPriceBook;
use Digitlimit\AiPlus\Pricing\CostCalculator;
use Digitlimit\AiPlus\Support\BillableContext;
use Digitlimit\AiPlus\Usage\EloquentUsageRepository;
use Digitlimit\AiPlus\Usage\EventMeasurementMapper;
use Digitlimit\AiPlus\Usage\UsageLedger;
use Digitlimit\AiPlus\Video\VideoFactory;
use Digitlimit\AiPlus\Video\VideoGenerator;
use Digitlimit\AiPlus\Video\VideoManager;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class AiPlusServiceProvider extends ServiceProvider
{
    /**
     * Contracts bound to their default implementation. Rebind any of them
     * in your own service provider to change behaviour (e.g. prices from a DB).
     *
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        UsageRepository::class => EloquentUsageRepository::class,
        BillableContext::class => BillableContext::class,
        EventMeasurementMapper::class => EventMeasurementMapper::class,
        VideoManager::class => VideoManager::class,
        VideoFactory::class => VideoFactory::class,
        AiPlus::class => AiPlus::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai-plus.php', 'ai-plus');

        $this->app->singleton(PriceBook::class, fn (Application $app) => new ConfigPriceBook(
            $app['config']->get('ai-plus.pricing.models', []),
        ));

        $this->app->singleton(CostCalculator::class);

        $this->app->singleton(BudgetLimitResolver::class, fn (Application $app) => new ConfigBudgetLimitResolver(
            $app['config']->get('ai-plus.budget.default_limit'),
        ));

        $this->app->singleton(UsageLedger::class, fn (Application $app) => new UsageLedger(
            $app->make(UsageRepository::class),
            $app->make(CostCalculator::class),
            (bool) $app['config']->get('ai-plus.usage.enabled', true),
        ));

        $this->app->singleton(BudgetGuard::class, fn (Application $app) => new BudgetGuard(
            $app->make(UsageRepository::class),
            $app->make(BudgetLimitResolver::class),
            $app->make(Cache::class),
            Period::from($app['config']->get('ai-plus.budget.period', 'month')),
            (int) $app['config']->get('ai-plus.budget.lock_seconds', 10),
        ));

        $this->app->singleton(VideoGenerator::class, fn (Application $app) => new VideoGenerator(
            $app->make(VideoManager::class),
            $app->make(UsageLedger::class),
            $app->make(BudgetGuard::class),
            $app['config']->get('ai-plus.pricing.unknown') === 'deny',
            (int) $app['config']->get('ai-plus.video.polling.interval', 5),
            (int) $app['config']->get('ai-plus.video.polling.max_attempts', 120),
        ));
    }

    public function boot(Dispatcher $events): void
    {
        $events->listen(EventMeasurementMapper::EVENTS, RecordUsage::class);

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/ai-plus.php' => config_path('ai-plus.php'),
            ], 'ai-plus-config');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'ai-plus-migrations');
        }
    }
}
