<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Tests;

/**
 * PennantPlus with both of its Keen history flags off before it boots, as a
 * host that keeps PennantPlus's history to itself configures it.
 */
abstract class HistoryOffTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('pennantplus.keen.history.routes', false);
        $app['config']->set('pennantplus.keen.history.mcp', false);
    }
}
