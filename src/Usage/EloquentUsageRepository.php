<?php

namespace Digitlimit\AiPlus\Usage;

use DateTimeInterface;
use Digitlimit\AiPlus\Contracts\UsageRepository;
use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Usage\Models\AiUsage;
use Illuminate\Database\Eloquent\Model;

final class EloquentUsageRepository implements UsageRepository
{
    public function record(
        Measurement $measurement,
        ?Money $cost,
        ?Model $billable = null,
        UsageStatus $status = UsageStatus::Settled,
        array $meta = [],
    ): AiUsage {
        $usage = new AiUsage([
            ...$this->attributes($measurement, $cost),
            'status' => $status,
            'meta' => $meta ?: null,
        ]);

        $usage->billable()->associate($billable);
        $usage->save();

        return $usage;
    }

    public function settle(int $usageId, Measurement $measurement, ?Money $cost): void
    {
        AiUsage::query()->whereKey($usageId)->update([
            ...$this->attributes($measurement, $cost),
            'status' => UsageStatus::Settled,
        ]);
    }

    public function release(int $usageId): void
    {
        // Only open reservations can be released; a settled cost stays.
        AiUsage::query()->whereKey($usageId)->where('status', UsageStatus::Reserved)->update([
            'status' => UsageStatus::Released,
        ]);
    }

    public function spentBy(Model $billable, ?DateTimeInterface $since = null): Money
    {
        $micros = AiUsage::query()
            ->forBillable($billable)
            ->counting()
            ->when($since, fn ($query) => $query->where('created_at', '>=', $since))
            ->sum('cost_micros');

        return Money::micros((int) $micros);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(Measurement $measurement, ?Money $cost): array
    {
        [$quantity, $unit] = $measurement->quantity();

        return [
            'invocation_id' => $measurement->invocationId,
            'kind' => $measurement->kind,
            'provider' => $measurement->provider,
            'model' => $measurement->model,
            'input_tokens' => $measurement->inputTokens,
            'output_tokens' => $measurement->outputTokens,
            'cache_read_tokens' => $measurement->cacheReadTokens,
            'cache_write_tokens' => $measurement->cacheWriteTokens,
            'quantity' => $quantity,
            'unit' => $unit,
            'cost_micros' => $cost?->micros,
        ];
    }
}
