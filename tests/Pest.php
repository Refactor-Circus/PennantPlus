<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use RefactorCircus\Keystone\Testing\McpTools;
use RefactorCircus\PennantPlus\Mcp\PennantPlusServer;
use RefactorCircus\PennantPlus\Tests\CortexTestCase;
use RefactorCircus\PennantPlus\Tests\OpenApiTestCase;
use RefactorCircus\PennantPlus\Tests\TestCase;

uses(TestCase::class)->in('Feature');
uses(CortexTestCase::class)->in('Cortex');
uses(OpenApiTestCase::class)->in('OpenApi');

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
 * Passport's cookie or an access token does for a host.
 */
function signInToApi(): User
{
    $user = User::forceCreate(['name' => 'Api Client', 'email' => 'api-client@example.com', 'password' => 'x']);

    test()->actingAs($user, 'api');

    return $user;
}
