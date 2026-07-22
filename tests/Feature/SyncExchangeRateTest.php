<?php

namespace Tests\Feature;

use App\Models\ExchangeRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SyncExchangeRateTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_the_usd_to_cop_rate_from_the_api(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['USD' => 1, 'COP' => 4123.45],
            ]),
        ]);

        $this->artisan('exchange-rate:sync')->assertSuccessful();

        $rate = ExchangeRate::latestRate();
        $this->assertNotNull($rate);
        $this->assertEquals(4123.45, (float) $rate->usd_to_cop);
    }

    public function test_it_does_not_fail_the_command_when_the_api_is_unreachable(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response(null, 500),
        ]);

        $this->artisan('exchange-rate:sync')->assertSuccessful();

        $this->assertNull(ExchangeRate::latestRate());
    }

    public function test_it_does_not_fail_when_the_response_has_no_cop_rate(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response(['rates' => ['USD' => 1]]),
        ]);

        $this->artisan('exchange-rate:sync')->assertSuccessful();

        $this->assertNull(ExchangeRate::latestRate());
    }
}
