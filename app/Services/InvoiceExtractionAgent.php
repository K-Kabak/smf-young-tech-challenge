<?php

namespace App\Services;

use GuzzleHttp\ClientInterface;
use Illuminate\Support\Facades\Http;

class InvoiceExtractionAgent
{
    public function __construct(
        private readonly InvoiceFallbackParser $fallbackParser,
        private readonly ?ClientInterface $client = null,
    ) {
    }

    public function extract(string $ocrText): array
    {
        if (config('ai.provider') !== 'ollama') {
            return $this->fallbackParser->parse($ocrText);
        }

        try {
            $response = Http::timeout(20)->post(config('ai.ollama_url').'/api/generate', [
                'model' => config('ai.ollama_model'),
                'stream' => false,
                'format' => 'json',
                'prompt' => $this->prompt($ocrText),
            ]);

            if (! $response->successful()) {
                return $this->fallbackParser->parse($ocrText);
            }

            $payload = $response->json();
            $decoded = json_decode((string) ($payload['response'] ?? ''), true);

            if (! is_array($decoded) || ! isset($decoded['contractor'], $decoded['items'], $decoded['payment'])) {
                return $this->fallbackParser->parse($ocrText);
            }

            $decoded['source'] = 'ollama';

            return $decoded;
        } catch (\Throwable) {
            return $this->fallbackParser->parse($ocrText);
        }
    }

    private function prompt(string $ocrText): string
    {
        return <<<PROMPT
Extract structured invoice or receipt data from this OCR text.
Return only valid JSON with this shape:
{
  "contractor": {"name": string, "address": string|null, "nip": string|null},
  "invoice": {"number": string|null, "issued_at": "YYYY-MM-DD"|null},
  "items": [{"name": string, "quantity": number, "unit_price": number|null, "total": number|null, "currency": "PLN"|"EUR"|"USD"}],
  "payment": {"amount": number|null, "currency": "PLN"|"EUR"|"USD", "method": string|null, "paid_at": "YYYY-MM-DD"|null}
}

OCR text:
{$ocrText}
PROMPT;
    }
}
