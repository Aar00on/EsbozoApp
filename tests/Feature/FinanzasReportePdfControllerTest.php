<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanzasReportePdfControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('facturas.reporte.pdf'))->assertRedirect(route('login'));
    }

    public function test_it_returns_a_valid_pdf_with_invoice_data(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Invoice::factory()->create(['status' => 'pagada', 'total' => 500]);

        $response = $this->actingAs($user)->get(route('facturas.reporte.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
