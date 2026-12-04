<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Mcp;

use RefactorCircus\Keystone\Mcp\Requests\Request as KeystoneRequest;
use RefactorCircus\PennantPlus\Domains\Feature\Services\FeatureFlagManager;

/**
 * Base MCP request: mirrors the HTTP request's `persist()` pattern so tools
 * stay thin and both surfaces resolve the same Actions.
 *
 * Feature flags have no model to hold a policy, so each request's
 * `authorize()` asks for the PennantPlus ability of its action
 * (`pennantplus.abilities.*`), the same one its HTTP request asks for.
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
     * Whether the user may set or forget a value for the scope the arguments
     * name, globally or in that scope.
     */
    protected function allowsChange(): bool
    {
        return $this->features()->allowsChange($this->user(), $this->all());
    }

    protected function features(): FeatureFlagManager
    {
        return app(FeatureFlagManager::class);
    }
}
