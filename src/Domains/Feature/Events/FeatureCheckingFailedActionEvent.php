<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Domains\Feature\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\PennantPlus\Domains\Feature\Data\CheckFeatureData;
use Throwable;

/**
 * `CheckFeatureAction` threw after it announced
 * `FeatureCheckingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class FeatureCheckingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CheckFeatureData $data,
    ) {}
}
