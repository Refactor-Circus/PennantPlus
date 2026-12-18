<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\SearchTools;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Keystone\Testing\McpTools;
use RefactorCircus\PennantPlus\Mcp\PennantPlusServer;
use RefactorCircus\PennantPlus\Support\Authorization\PennantPlusAbilities;
use RefactorCircus\PennantPlus\Tests\CortexTestCase;
use RefactorCircus\PennantPlus\Tests\HistoryOffTestCase;
use RefactorCircus\PennantPlus\Tests\OpenApiTestCase;
use RefactorCircus\PennantPlus\Tests\TestCase;

uses(TestCase::class)->in('Feature');
uses(CortexTestCase::class)->in('Cortex');
uses(OpenApiTestCase::class)->in('OpenApi');
uses(HistoryOffTestCase::class)->in('HistoryOff');

/**
 * Call a PennantPlus tool as an MCP client does, through tool search, with
 * its answer checked against the tool's output schema.
 *
 * @param  class-string<Tool>  $tool
 * @param  array<string, mixed>  $arguments
 */
function mcpTool(string $tool, array $arguments = []): TestResponse
{
    return McpTools::call(PennantPlusServer::class, $tool, $arguments);
}

function makeUser(string $email = 'ada@example.com'): User
{
    return User::forceCreate(['name' => 'Ada', 'email' => $email, 'password' => 'x']);
}

/**
 * Sign a client in to the API's `api` guard (Passport's, `auth:api`), as
 * Passport's cookie or an access token does for a host, holding every
 * PennantPlus ability unless given the ones to hold.
 *
 * @param  array<int, string>|null  $abilities
 */
function signInToApi(?array $abilities = null): User
{
    $user = User::forceCreate(['name' => 'Api Client', 'email' => 'api-client@example.com', 'password' => 'x']);

    grantAbilities($user, $abilities ?? array_keys(PennantPlusAbilities::ABILITIES));

    test()->actingAs($user, 'api');

    return $user;
}

/**
 * Grant the user PennantPlus abilities through Keystone's fake permissions,
 * globally or in a scope, installing the fake on first use.
 *
 * @param  array<int, string>  $abilities
 */
function grantAbilities(User $user, array $abilities, mixed $scope = null): FakePermissions
{
    $permissions = app(Permissions::class);
    $fake = $permissions instanceof FakePermissions ? $permissions : FakePermissions::install();

    foreach ($abilities as $ability) {
        $fake->grant($user, $ability, $scope);
    }

    return $fake;
}

/**
 * The tool names the PennantPlus server's tool search finds for a query.
 *
 * @return array<int, string>
 */
function pennantPlusSearchedTools(string $query): array
{
    $search = (new PennantPlusServer(new FakeTransporter))->createContext()->tools()
        ->first(fn (Tool $tool): bool => $tool instanceof SearchTools);

    expect($search)->toBeInstanceOf(SearchTools::class);

    /** @var SearchTools $search */
    $response = PennantPlusServer::tool($search, ['query' => $query, 'limit' => 50])->assertOk();

    /** @var array{result: array{content: list<array{text: string}>}} $payload */
    $payload = (fn (): array => $this->response->toArray())->call($response);

    /** @var array{tools: list<array{name: string}>} $found */
    $found = json_decode($payload['result']['content'][0]['text'], true, 512, JSON_THROW_ON_ERROR);

    return array_column($found['tools'], 'name');
}
