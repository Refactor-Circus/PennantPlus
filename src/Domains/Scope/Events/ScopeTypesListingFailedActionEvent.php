<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Domains\Scope\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListScopeTypesAction` threw after it announced
 * `ScopeTypesListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ScopeTypesListingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
    ) {}
}
