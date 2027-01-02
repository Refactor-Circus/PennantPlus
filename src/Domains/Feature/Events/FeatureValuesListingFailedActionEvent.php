<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Domains\Feature\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\PennantPlus\Domains\Feature\Data\ListFeatureValuesData;
use Throwable;

/**
 * `ListFeatureValuesAction` threw after it announced
 * `FeatureValuesListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class FeatureValuesListingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListFeatureValuesData $filters,
    ) {}
}
