<?php

declare(strict_types=1);

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

it('registers exactly the pennantplus api routes, with their verbs and uris', function (): void {
    $routes = [];

    /** @var RoutingRoute $route */
    foreach (Route::getRoutes()->getRoutes() as $route) {
        // A route is PennantPlus's when PennantPlus's own controller serves it;
        // Keen registers its history route inside PennantPlus's route group, so
        // the `pennantplus.` name prefix no longer tells the two apart.
        if (str_starts_with((string) $route->getControllerClass(), 'RefactorCircus\\PennantPlus\\')) {
            $routes[(string) $route->getName()] = implode('|', $route->methods()).' '.$route->uri();
        }
    }

    ksort($routes);

    expect($routes)->toBe([
        'pennantplus.features.check' => 'GET|HEAD pennantplus/features/{feature}/check',
        'pennantplus.features.destroy' => 'DELETE pennantplus/features/{feature}',
        'pennantplus.features.index' => 'GET|HEAD pennantplus/features',
        'pennantplus.features.show' => 'GET|HEAD pennantplus/features/{feature}',
        'pennantplus.scopes.index' => 'GET|HEAD pennantplus/scopes',
        'pennantplus.scopes.models' => 'GET|HEAD pennantplus/scopes/{type}/models',
        'pennantplus.values.destroy' => 'DELETE pennantplus/values',
        'pennantplus.values.index' => 'GET|HEAD pennantplus/values',
        'pennantplus.values.update' => 'PUT pennantplus/values',
    ]);
});

it('lists the history route keen serves in the pennantplus group', function (): void {
    $route = Route::getRoutes()->getByName('pennantplus.history.index');

    expect($route)->toBeInstanceOf(RoutingRoute::class)
        ->and(implode('|', $route?->methods() ?? []).' '.$route?->uri())->toBe('GET|HEAD pennantplus/history');
});
