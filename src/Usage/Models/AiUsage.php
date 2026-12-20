<?php

namespace Digitlimit\AiPlus\Usage\Models;

use Digitlimit\AiPlus\Support\Money;
use Digitlimit\AiPlus\Usage\UsageKind;
use Digitlimit\AiPlus\Usage\UsageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string|null $invocation_id
 * @property UsageKind $kind
 * @property UsageStatus $status
 * @property string $provider
 * @property string $model
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int $cache_read_tokens
 * @property int $cache_write_tokens
 * @property string|null $quantity
 * @property string|null $unit
 * @property int|null $cost_micros
 * @property array<string, mixed>|null $meta
 */
class AiUsage extends Model
{
    protected $guarded = ['id'];

    public function getTable(): string
    {
        return config('ai-plus.usage.table', 'ai_usage');
    }

    public function getConnectionName(): ?string
    {
        return config('ai-plus.usage.connection') ?? parent::getConnectionName();
    }

    protected function casts(): array
    {
        return [
            'kind' => UsageKind::class,
            'status' => UsageStatus::class,
            'cost_micros' => 'integer',
            'meta' => 'array',
        ];
    }

    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    public function cost(): ?Money
    {
        return $this->cost_micros === null ? null : Money::micros($this->cost_micros);
    }

    /**
     * Entries that count towards spend: settled costs and open reservations.
     */
    public function scopeCounting(Builder $query): void
    {
        $query->whereIn('status', [UsageStatus::Settled, UsageStatus::Reserved]);
    }

    public function scopeForBillable(Builder $query, Model $billable): void
    {
        $query->where('billable_type', $billable->getMorphClass())
            ->where('billable_id', $billable->getKey());
    }
}
