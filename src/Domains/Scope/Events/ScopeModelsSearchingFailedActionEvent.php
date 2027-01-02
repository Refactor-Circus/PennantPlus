<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Domains\Scope\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\PennantPlus\Domains\Scope\Data\SearchScopeModelsData;
use Throwable;

/**
 * `SearchScopeModelsAction` threw after it announced
 * `ScopeModelsSearchingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ScopeModelsSearchingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public SearchScopeModelsData $data,
    ) {}
}
