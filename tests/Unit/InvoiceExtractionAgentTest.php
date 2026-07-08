<?php

namespace Tests\Unit;

use App\Services\InvoiceExtractionAgent;
use App\Services\InvoiceFallbackParser;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InvoiceExtractionAgentTest extends TestCase
{
    public function test_invalid_ollama_response_falls_back_to_regex_parser(): void
    {
        Config::set('ai.provider', 'ollama');
        Config::set('ai.ollama_url', 'http://ollama.test');
        Config::set('ai.ollama_model', 'llama3.1');

        Http::fake([
            'ollama.test/api/generate' => Http::response(['response' => 'not-json'], 200),
        ]);

        $agent = new InvoiceExtractionAgent(new InvoiceFallbackParser());
        $result = $agent->extract('Sprzedawca: Demo Sp. z o.o. NIP: 1234567890 Razem: 99,00 PLN');

        self::assertSame('fallback-regex', $result['source']);
        self::assertSame('Demo Sp. z o.o. NIP: 1234567890 Razem: 99,00 PLN', $result['contractor']['name']);
        self::assertSame(99.0, $result['payment']['amount']);
    }
}
