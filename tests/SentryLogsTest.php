<?php

namespace Tv2regionerne\StatamicCuratedCollection\Tests;

use Orchestra\Testbench\Attributes\WithConfig;
use stdClass;

class SentryLogsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app->instance('sentry', new stdClass);
        $app['config']->set('logging.channels.sentry_logs.driver', 'sentry_logs');
    }

    public function test_observation_enables_sentry_logs_by_default(): void
    {
        $this->assertTrue(config('sentry.enable_logs'));
    }

    #[WithConfig('curated-collections.observe_entry_permissions', false, defer: false)]
    public function test_enforcement_does_not_enable_sentry_logs(): void
    {
        $this->assertFalse(config('sentry.enable_logs', false));
    }

    #[WithConfig('curated-collections.observe_entry_permissions', false, defer: false)]
    #[WithConfig('sentry.enable_logs', true, defer: false)]
    public function test_enforcement_preserves_independent_sentry_logging(): void
    {
        $this->assertTrue(config('sentry.enable_logs'));
    }
}
