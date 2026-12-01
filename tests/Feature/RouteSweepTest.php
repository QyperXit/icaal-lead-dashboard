<?php

use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * Every route named manage.* or installer.* is checked automatically, so a route added later
 * is covered without editing this file.
 *
 * Route parameters are filled with an ID that doesn't exist. The wrong portal must still get a 403,
 * which proves the portal check runs before the record lookup (a lookup first would give a 404).
 *
 * @return list<array{method: string, uri: string, name: string}>
 */
function portalRoutes(string $portal): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route) => str_starts_with((string) $route->getName(), $portal.'.'))
        ->map(fn (RoutingRoute $route) => [
            'method' => collect($route->methods())->reject(fn ($method) => $method === 'HEAD')->first(),
            'uri' => '/'.preg_replace('/\{[^}]+\}/', '999999', $route->uri()),
            'name' => (string) $route->getName(),
        ])
        ->values()
        ->all();
}

/**
 * @param  list<array{method: string, uri: string, name: string}>  $routes
 * @return list<string>
 */
function routesNotAnswering(int $expectedStatus, array $routes): array
{
    $failures = [];

    foreach ($routes as $route) {
        $status = test()->call($route['method'], $route['uri'])->getStatusCode();

        if ($status !== $expectedStatus) {
            $failures[] = "{$route['method']} {$route['uri']} ({$route['name']}) answered {$status}";
        }
    }

    return $failures;
}

it('finds routes in both portals, so the sweep is not empty', function () {
    expect(portalRoutes('manage'))->not->toBeEmpty()
        ->and(portalRoutes('installer'))->not->toBeEmpty();
});

it('refuses every management route to installer users', function (string $role) {
    $this->actingAs(User::factory()->forInstaller()->{$role}()->create());

    expect(routesNotAnswering(403, portalRoutes('manage')))->toBe([]);
})->with(['admin', 'staff']);

it('refuses every installer route to managers', function (string $role) {
    $this->actingAs(User::factory()->manager()->{$role}()->create());

    expect(routesNotAnswering(403, portalRoutes('installer')))->toBe([]);
})->with(['admin', 'staff']);

it('sends guests to the login page from every portal route', function () {
    expect(routesNotAnswering(302, [...portalRoutes('manage'), ...portalRoutes('installer')]))->toBe([]);
});

it('refuses every user management route to staff in their own portal', function (string $portal) {
    $staff = $portal === 'manage'
        ? User::factory()->manager()->staff()->create()
        : User::factory()->forInstaller()->staff()->create();
    $this->actingAs($staff);

    $userRoutes = array_values(array_filter(
        portalRoutes($portal),
        fn (array $route) => str_contains($route['name'], '.users.'),
    ));

    expect($userRoutes)->not->toBeEmpty()
        ->and(routesNotAnswering(403, $userRoutes))->toBe([]);
})->with(['manage', 'installer']);

it('puts the portal middleware on every portal route', function () {
    $requiredMiddleware = ['manage' => 'portal:management', 'installer' => 'portal:installer'];

    $missing = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route) => preg_match('/^(manage|installer)\./', (string) $route->getName()))
        ->reject(fn (RoutingRoute $route) => in_array($requiredMiddleware[strtok((string) $route->getName(), '.')], $route->gatherMiddleware(), true))
        ->map(fn (RoutingRoute $route) => $route->getName())
        ->values()
        ->all();

    expect($missing)->toBe([]);
});

it('requires login on every route except an explicit public list', function () {
    $public = [
        'home',
        'up',
        'well-known.passkeys',
        'storage.local',
        'storage.local.upload',
        'api.leads.store',
    ];

    $unguarded = collect(Route::getRoutes()->getRoutes())
        ->reject(fn (RoutingRoute $route) => str_starts_with($route->uri(), '_inertia/'))
        ->reject(fn (RoutingRoute $route) => in_array($route->getName() ?? $route->uri(), $public, true))
        ->reject(fn (RoutingRoute $route) => collect($route->gatherMiddleware())
            ->contains(fn ($middleware) => is_string($middleware) && preg_match('/^(auth|guest)(:|$)/', $middleware)))
        ->map(fn (RoutingRoute $route) => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($unguarded)->toBe([]);
});
