<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    public function test_value_is_parsed_from_configuration(): void
    {
        $this->assertNull(AppServiceProvider::trustedProxies(null));
        $this->assertNull(AppServiceProvider::trustedProxies(''));
        $this->assertSame('*', AppServiceProvider::trustedProxies('*'));
        $this->assertSame(['10.0.0.1', '10.0.0.0/24'], AppServiceProvider::trustedProxies('10.0.0.1, 10.0.0.0/24,'));
    }

    public function test_forwarded_https_is_honoured_only_from_trusted_proxy(): void
    {
        config(['app.trusted_proxies' => '10.0.0.1']);
        (new AppServiceProvider($this->app))->boot();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'werkzeug.example.intern', 'X-Forwarded-Port' => '443'])
            ->assertOk()
            ->assertSee('action="https://werkzeug.example.intern/login"', false);

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.50'])
            ->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'boese.example'])
            ->assertOk()
            ->assertDontSee('https://boese.example', false);
    }
}
