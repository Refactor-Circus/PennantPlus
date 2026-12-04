<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Domains\Feature\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\PennantPlus\Domains\Feature\Actions\ListFeaturesAction;
use RefactorCircus\PennantPlus\Domains\Feature\Http\Resources\FeatureResource;
use RefactorCircus\PennantPlus\Mcp\Request;

final class ListFeaturesMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->allowsTo('view');
    }

    protected function handle(array $validated): ResponseFactory
    {
        return FeatureResource::collection(app(ListFeaturesAction::class)->execute())->toStructuredResponse();
    }
}
