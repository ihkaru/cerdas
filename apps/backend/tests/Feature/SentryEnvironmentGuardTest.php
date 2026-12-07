<?php

namespace Tests\Feature;

use Sentry\State\HubInterface;
use Tests\TestCase;

class SentryEnvironmentGuardTest extends TestCase
{
    public function test_sentry_dsn_is_disabled_in_testing_environment(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertNull(config('sentry.dsn'));
        $this->assertSame('', (string) env('SENTRY_DSN', ''));
        $this->assertSame('', (string) env('SENTRY_LARAVEL_DSN', ''));
    }

    public function test_sentry_config_returns_null_in_testing_even_when_env_dsn_is_set(): void
    {
        $previousDsn = getenv('SENTRY_DSN');
        $previousLaravelDsn = getenv('SENTRY_LARAVEL_DSN');
        $previousAppEnv = getenv('APP_ENV');

        putenv('APP_ENV=testing');
        putenv('SENTRY_DSN=https://public@sre.dvlpid.my.id/cerdas');
        putenv('SENTRY_LARAVEL_DSN=https://public@sre.dvlpid.my.id/cerdas');
        $_ENV['APP_ENV'] = 'testing';
        $_ENV['SENTRY_DSN'] = 'https://public@sre.dvlpid.my.id/cerdas';
        $_ENV['SENTRY_LARAVEL_DSN'] = 'https://public@sre.dvlpid.my.id/cerdas';

        try {
            $config = require base_path('config/sentry.php');

            $this->assertNull($config['dsn']);
        } finally {
            $this->restoreEnv('APP_ENV', $previousAppEnv);
            $this->restoreEnv('SENTRY_DSN', $previousDsn);
            $this->restoreEnv('SENTRY_LARAVEL_DSN', $previousLaravelDsn);
        }
    }

    public function test_sentry_hub_has_no_active_dsn_client_in_testing(): void
    {
        $hub = $this->app->make(HubInterface::class);
        $client = $hub->getClient();

        $this->assertTrue(
            $client === null || $client->getOptions()->getDsn() === null,
            'Sentry client must not have an active DSN in the testing environment.'
        );
    }

    private function restoreEnv(string $key, string|false $previous): void
    {
        if ($previous === false) {
            putenv($key);
            unset($_ENV[$key]);
        } else {
            putenv("{$key}={$previous}");
            $_ENV[$key] = $previous;
        }
    }
}
