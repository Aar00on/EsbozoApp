<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportesPdfControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('reportes.pdf'))->assertRedirect(route('login'));
    }

    public function test_it_returns_a_valid_pdf_with_reportes_data(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $client = Client::factory()->create(['name' => 'Cliente Rentable']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'total' => 500]);

        $response = $this->actingAs($user)->get(route('reportes.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_it_works_with_no_data_at_all(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->get(route('reportes.pdf'));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
