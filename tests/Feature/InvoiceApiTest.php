<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_crud_flow(): void
    {
        $payload = [
            'number' => 'FV/1/2026',
            'issued_at' => '2026-07-08',
            'contractor' => [
                'name' => 'Demo Sp. z o.o.',
                'nip' => '1234567890',
                'address' => 'ul. Testowa 1, Warszawa',
            ],
            'items' => [[
                'name' => 'Usługa programistyczna',
                'quantity' => 2,
                'unit_price' => 100,
                'total' => 200,
                'currency' => 'PLN',
            ]],
            'payment' => [
                'amount' => 200,
                'currency' => 'PLN',
                'method' => 'bank_transfer',
                'paid_at' => '2026-07-08',
            ],
        ];

        $createdId = $this->postJson('/api/invoices', $payload)
            ->assertCreated()
            ->assertJsonPath('data.number', 'FV/1/2026')
            ->assertJsonPath('data.contractor.name', 'Demo Sp. z o.o.')
            ->json('data.id');

        $this->getJson('/api/invoices')
            ->assertOk()
            ->assertJsonPath('data.0.id', $createdId);

        $this->getJson('/api/invoices/'.$createdId)
            ->assertOk()
            ->assertJsonPath('data.items.0.name', 'Usługa programistyczna');

        $this->patchJson('/api/invoices/'.$createdId, [
            'number' => 'FV/2/2026',
            'contractor' => ['name' => 'Demo Updated Sp. z o.o.'],
        ])
            ->assertOk()
            ->assertJsonPath('data.number', 'FV/2/2026')
            ->assertJsonPath('data.contractor.name', 'Demo Updated Sp. z o.o.');

        $this->deleteJson('/api/invoices/'.$createdId)->assertNoContent();
        $this->assertDatabaseMissing('invoices', ['id' => $createdId]);
    }

    public function test_openapi_documentation_endpoint_is_available(): void
    {
        $this->get('/api/documentation')
            ->assertOk()
            ->assertSee('SwaggerUIBundle', false);

        $this->getJson('/api/openapi.json')
            ->assertOk()
            ->assertJsonPath('info.title', 'SMF Young Tech Challenge API');
    }
}
