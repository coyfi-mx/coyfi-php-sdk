<?php

namespace Tests\Unit;

use Coyfi\Coyfi;
use Tests\TestCase;

class EnvTest extends TestCase
{
    /**
     * @test
     */
    public function envFallsBackToGetenv(): void
    {
        // Con `php artisan config:cache` Laravel no llena $_ENV; las variables reales del proceso deben leerse igual.
        unset($_ENV['COYFI_SDK_TEST_VAR'], $_SERVER['COYFI_SDK_TEST_VAR']);
        putenv('COYFI_SDK_TEST_VAR=desde-getenv');

        $this->assertSame('desde-getenv', Coyfi::env('COYFI_SDK_TEST_VAR'));

        putenv('COYFI_SDK_TEST_VAR');
        $this->assertSame('default', Coyfi::env('COYFI_SDK_TEST_VAR', 'default'));
    }

    /**
     * @test
     */
    public function envPrefersEnvSuperglobal(): void
    {
        $_ENV['COYFI_SDK_TEST_VAR'] = 'desde-env';
        putenv('COYFI_SDK_TEST_VAR=desde-getenv');

        $this->assertSame('desde-env', Coyfi::env('COYFI_SDK_TEST_VAR'));

        unset($_ENV['COYFI_SDK_TEST_VAR']);
        putenv('COYFI_SDK_TEST_VAR');
    }
}
