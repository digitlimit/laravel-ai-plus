# Laravel AI Plus

Cost tracking, spend budgets and video generation for the official [Laravel AI SDK](https://github.com/laravel/ai).

`laravel/ai` gives you agents, images, audio, embeddings and transcription, and reports token counts. It does not tell you what those calls cost, who made them, or stop a user who has spent too much. It also has no video generation. This package adds those features without replacing anything: keep using `laravel/ai` as you do today.

- **Usage ledger:** every `laravel/ai` call is written to an `ai_usage` table with its provider, model, tokens, cost and the user (or team) it belongs to.
- **Budgets:** give each user, team or workspace a spend limit per day, week, month, year or lifetime. Agents stop before they run when the limit is reached.
- **Video generation:** `Video::of('...')->seconds(5)->estimate()` shows the price before you spend anything. `maxSpend()` and budgets block expensive clips. Runs sync or on the queue, saves to any disk, and ships with a fal.ai driver.
- **Testing:** `Video::fake()` costs nothing in CI, and `laravel/ai` fakes are recorded too, so you can assert on cost.

> Status: v0.1, early. The API may change before 1.0.

## Install

```bash
composer require digitlimit/laravel-ai-plus
```

```bash
php artisan vendor:publish --tag=ai-plus-config
```

```bash
php artisan migrate
```

Requires PHP 8.3+, Laravel 12 or 13, and `laravel/ai` 1.6+. Budgets use cache locks, so use a cache store that supports locks (redis, database, file, array).

## Prices

The package ships **no default prices**. Prices change often, and a wrong price is worse than no price. Copy the rates from your provider's pricing page into `config/ai-plus.php`, in USD:

```php
'pricing' => [
    'unknown' => 'allow', // or 'deny' to refuse videos that cannot be estimated

    'models' => [
        // Per 1M tokens
        'openai:gpt-5-mini' => ['input' => 0.25, 'output' => 2.00, 'cache_read' => 0.025],

        // Any model of a provider
        'anthropic:*' => ['input' => 3.00, 'output' => 15.00],

        // Per image
        'openai:gpt-image-1' => ['per_image' => 0.04],

        // Video, per second, by resolution
        'fal:fal-ai/bytedance/seedance/v1/pro/fast/text-to-video' => [
            'per_second' => ['480p' => 0.00, '720p' => 0.00, '1080p' => 0.00],
        ],
    ],
],
```

Lookup order is `provider:model`, then `model`, then `provider:*`. Rates: `input`, `output`, `cache_read`, `cache_write` (per 1M tokens), `per_image`, `per_second` (flat or per resolution), `per_minute`, `per_1k_characters`.

A call without a price is still recorded, with a `null` cost. You can also set prices at runtime, for example from your database:

```php
AiPlus::price('openai:gpt-5-mini', ['input' => 0.25, 'output' => 2.00]);
```

## Who pays

Tell the package who each call belongs to. The billable can be any Eloquent model.

```php
use Digitlimit\AiPlus\Facades\AiPlus;

// For one block of code
AiPlus::for($team, fn () => (new SalesCoach)->prompt('Analyse this transcript'));

// For the rest of the request or job (for example in middleware)
AiPlus::bill($request->user());

// Fallback when nothing was set
AiPlus::resolveBillableUsing(fn () => auth()->user()?->currentTeam);
```

The billable is kept in Laravel's hidden [Context](https://laravel.com/docs/context), so queued `laravel/ai` jobs are charged to the same model. Conversations remembered by `laravel/ai` are charged to their user when nothing else was set.

## Budgets

Set a default limit in `.env`:

```dotenv
AI_PLUS_DEFAULT_BUDGET=20
AI_PLUS_BUDGET_PERIOD=month
```

Or give each model its own limit:

```php
use Digitlimit\AiPlus\Contracts\HasAiBudget;

class Team extends Model implements HasAiBudget
{
    public function aiBudgetLimit(): float|int|null
    {
        return $this->plan->monthly_ai_budget; // null = unlimited
    }
}
```

Stop agents that are over budget with the step middleware:

```php
use Digitlimit\AiPlus\Middleware\EnforceBudget;
use Laravel\Ai\Contracts\HasMiddleware;

class SalesCoach implements Agent, HasMiddleware
{
    use Promptable;

    public function middleware(): array
    {
        return [app(EnforceBudget::class)];
    }
}
```

Check budgets yourself:

```php
AiPlus::spent($team);           // Money
AiPlus::remaining($team);       // Money, or null when unlimited
AiPlus::ensureCanSpend($team, 0.50); // throws BudgetExceededException
```

A `BudgetExceeded` event fires every time a call is refused.

**How strict is it?** Video costs are known before generation, so the estimate is reserved under a lock and parallel requests cannot overshoot. Text costs are only known after the call, so an agent may start while some money is left and finish slightly over the limit. The next call is then refused.

## Video

Add your fal key:

```dotenv
FAL_KEY=your-key
```

```php
use Digitlimit\AiPlus\Facades\Video;

$pending = Video::of('A busy market in Onitsha at sunrise, handheld camera')
    ->seconds(5)
    ->resolution('720p')
    ->landscape()
    ->for($user)
    ->maxSpend(1.00);

$pending->estimate()->cost;  // Money, before anything is spent

$video = $pending->generate(); // waits for the result
$video->url();
$video->cost;
$video->store('videos', 's3');
```

Image-to-video takes a URL or any `laravel/ai` image file:

```php
use Laravel\Ai\Files\Image;

Video::of('The woman turns and smiles')->image(Image::fromPath('portrait.png'))->seconds(5)->generate();
```

Use any model on fal, and pass model-specific input as provider options:

```php
Video::of('...')->withProviderOptions(['camera_fixed' => true])->generate('fal', 'fal-ai/kling-video/v2.1/master/text-to-video');
```

### Queue

```php
Video::of('...')->seconds(5)->resolution('720p')->for($user)->storeOn('s3', 'videos')->queue();
```

The queued job reserves the budget, submits the request, and checks the status with delayed jobs, so no worker sleeps. Listen for the result:

```php
use Digitlimit\AiPlus\Events\VideoGenerated;
use Digitlimit\AiPlus\Events\VideoFailed;

Event::listen(function (VideoGenerated $event) {
    $event->response->path;  // stored path
    $event->response->cost;
});
```

On failure the reservation is released, so a failed video costs the user nothing.

### Add a provider

Drivers implement `Digitlimit\AiPlus\Contracts\VideoDriver` (submit, status, result) and register with `extend`:

```php
use Digitlimit\AiPlus\Video\VideoManager;

app(VideoManager::class)->extend('kie', fn ($app, array $config, string $name) => new KieDriver($config));
```

```php
// config/ai-plus.php
'video' => ['providers' => ['kie' => ['driver' => 'kie', 'key' => env('KIE_KEY')]]],
```

## Usage reports

`AiPlus::usage()` is an Eloquent query on the ledger:

```php
AiPlus::usage()
    ->where('created_at', '>=', now()->startOfMonth())
    ->selectRaw('model, count(*) as calls, sum(cost_micros) / 1000000 as usd')
    ->groupBy('model')
    ->get();
```

Costs are stored as integer micro-dollars (`cost_micros`, 1 USD = 1,000,000) so many small costs add up exactly. A `UsageRecorded` event fires for every entry.

## Testing

```php
Video::fake(['https://example.test/clip.mp4']);

// ... your code ...

Video::assertGenerated(fn ($request) => $request->seconds === 5);
Video::assertNothingGenerated();
```

`Video::fake()` accepts URLs, `GeneratedVideo` objects, or exceptions to simulate failures. Budgets and the ledger stay active, so you can test spend limits without spending.

## Extending

Every service is bound to a contract in the container. Rebind one to change behaviour:

| Contract | Default |
| --- | --- |
| `Contracts\PriceBook` | `Pricing\ConfigPriceBook` |
| `Contracts\UsageRepository` | `Usage\EloquentUsageRepository` |
| `Contracts\BudgetLimitResolver` | `Budget\ConfigBudgetLimitResolver` |

## Roadmap

- More video drivers: Kie, BytePlus (Seedance)
- Webhook completion as well as polling
- Cheapest-provider routing for the same model
- Filament / Livewire cost dashboard
- Music generation

Contributions are welcome, and a new video driver is a good first pull request.

## License

MIT
