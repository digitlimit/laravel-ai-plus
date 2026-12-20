<?php

namespace Digitlimit\AiPlus\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Context;

/**
 * Knows which model (user, team, workspace) pays for the current AI calls.
 *
 * The billable is kept in Laravel's hidden Context, so it follows the
 * request into queued jobs without being passed around by hand.
 */
final class BillableContext
{
    private const string KEY = 'ai-plus.billable';

    /** @var (Closure(): ?Model)|null */
    private ?Closure $fallback = null;

    /**
     * Run the callback with the given model as the billable.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function run(?Model $billable, Closure $callback): mixed
    {
        $previous = Context::getHidden(self::KEY);

        $this->set($billable);

        try {
            return $callback();
        } finally {
            $previous === null
                ? Context::forgetHidden(self::KEY)
                : Context::addHidden(self::KEY, $previous);
        }
    }

    /**
     * Set the billable for the rest of the request or job.
     */
    public function set(?Model $billable): void
    {
        if ($billable === null) {
            Context::forgetHidden(self::KEY);

            return;
        }

        Context::addHidden(self::KEY, [$billable->getMorphClass(), $billable->getKey()]);
    }

    /**
     * Resolve the billable when none was set, e.g. from the authenticated user.
     *
     * @param  Closure(): ?Model  $resolver
     */
    public function resolveUsing(Closure $resolver): void
    {
        $this->fallback = $resolver;
    }

    public function current(): ?Model
    {
        $reference = Context::getHidden(self::KEY);

        if (is_array($reference)) {
            [$type, $id] = $reference;
            $class = Relation::getMorphedModel($type) ?? $type;

            return $class::query()->find($id);
        }

        return $this->fallback ? ($this->fallback)() : null;
    }
}
