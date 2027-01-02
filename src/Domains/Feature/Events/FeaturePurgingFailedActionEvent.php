<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Domains\Feature\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\PennantPlus\Domains\Feature\Data\PurgeFeatureData;
use Throwable;

/**
 * `PurgeFeatureAction` threw after it announced `FeaturePurgingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class FeaturePurgingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public PurgeFeatureData $data,
    ) {}
}
