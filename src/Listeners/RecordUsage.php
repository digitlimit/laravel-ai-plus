<?php

namespace Digitlimit\AiPlus\Listeners;

use Digitlimit\AiPlus\Support\BillableContext;
use Digitlimit\AiPlus\Usage\EventMeasurementMapper;
use Digitlimit\AiPlus\Usage\UsageLedger;
use Illuminate\Database\Eloquent\Model;
use Laravel\Ai\Events\AgentPrompted;

/**
 * Writes every laravel/ai generation to the usage ledger.
 */
final readonly class RecordUsage
{
    public function __construct(
        private EventMeasurementMapper $mapper,
        private UsageLedger $ledger,
        private BillableContext $billable,
    ) {}

    public function handle(object $event): void
    {
        if (! $this->ledger->enabled() || ! $measurement = $this->mapper->map($event)) {
            return;
        }

        $this->ledger->record($measurement, $this->billableFor($event));
    }

    /**
     * An explicit billable wins; otherwise a conversation's user pays for its agent calls.
     */
    private function billableFor(object $event): ?Model
    {
        if ($billable = $this->billable->current()) {
            return $billable;
        }

        $conversationUser = $event instanceof AgentPrompted ? $event->response->conversationUser : null;

        return $conversationUser instanceof Model ? $conversationUser : null;
    }
}
