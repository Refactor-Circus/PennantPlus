<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Http;

use RefactorCircus\Keystone\Http\Requests\Request as KeystoneRequest;
use RefactorCircus\PennantPlus\Domains\Feature\Services\FeatureFlagManager;

/**
 * Base HTTP request.
 *
 * Validation rules come from the Data of the Action the request wraps, and
 * `persist()` calls that same Action. Feature flags have no model to hold a
 * policy, so each request's `authorize()` asks for the PennantPlus ability
 * of its action (`pennantplus.abilities.*`) rather than a policy.
 */
abstract class Request extends KeystoneRequest
{
    /**
     * Whether the user may take the action: `view`, `update`,
     * `update_scoped`, `purge` or `history`.
     */
    protected function allowsTo(string $action): bool
    {
        return $this->features()->allows($this->user(), $action);
    }

    /**
     * Whether the user may set or forget a value for the scope the input
     * names, globally or in that scope.
     */
    protected function allowsChange(): bool
    {
        return $this->features()->allowsChange($this->user(), $this->all());
    }

    protected function features(): FeatureFlagManager
    {
        return app(FeatureFlagManager::class);
    }

    /**
     * Feed a route parameter into validation under the same name.
     */
    protected function mergeRouteParameter(string $name): void
    {
        $value = $this->route($name);

        if (is_string($value)) {
            $this->merge([$name => $value]);
        }
    }
}
