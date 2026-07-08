<?php

namespace Tests\Feature;

use App\Services\InvoiceExtractionAgent;
use App\Services\InvoiceTextExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_stores_file_and_extracted_invoice_data(): void
    {
        Storage::fake('local');

        $this->app->instance(InvoiceTextExtractor::class, new class extends InvoiceTextExtractor {
            public function extractUploadedFile(UploadedFile $file, string $storedPath): string
            {
                return 'Sprzedawca: Demo Sp. z o.o. NIP: 1234567890 Razem: 246,00 PLN';
            }
        });

        $this->app->instance(InvoiceExtractionAgent::class, new class extends InvoiceExtractionAgent {
            public function __construct()
            {
            }

            public function extract(string $ocrText): array
            {
                return [
                    'contractor' => [
                        'name' => 'Demo Sp. z o.o.',
                        'address' => 'ul. Testowa 1',
                        'nip' => '1234567890',
                    ],
                    'invoice' => [
                        'number' => 'FV/UPLOAD/2026',
                        'issued_at' => '2026-07-08',
                    ],
                    'items' => [[
                        'name' => 'Usługa OCR',
                        'quantity' => 1,
                        'unit_price' => 246,
                        'total' => 246,
                        'currency' => 'PLN',
                    ]],
                    'payment' => [
                        'amount' => 246,
                        'currency' => 'PLN',
                        'method' => 'card',
                        'paid_at' => '2026-07-08',
                    ],
                    'source' => 'test',
                ];
            }
        });

        $response = $this->postJson('/api/invoices/upload', [
            'file' => UploadedFile::fake()->create('invoice.pdf', 12, 'application/pdf'),
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', 'processed')
            ->assertJsonPath('data.contractor.nip', '1234567890')
            ->assertJsonPath('data.items.0.total', 246)
            ->assertJsonPath('data.payment.method', 'card');

        $this->assertDatabaseHas('invoices', ['number' => 'FV/UPLOAD/2026']);
        Storage::disk('local')->assertExists($response->json('data.file_path'));
    }
}
