<?php

namespace App\Services;

use Illuminate\Support\Str;

class InvoiceFallbackParser
{
    public function parse(string $text): array
    {
        $normalized = $this->normalize($text);
        $currency = $this->detectCurrency($normalized);

        return [
            'contractor' => [
                'name' => $this->detectContractorName($normalized),
                'address' => $this->detectAddress($normalized),
                'nip' => $this->detectNip($normalized),
            ],
            'invoice' => [
                'number' => $this->detectInvoiceNumber($normalized),
                'issued_at' => $this->detectDate($normalized),
            ],
            'items' => $this->detectItems($normalized, $currency),
            'payment' => [
                'amount' => $this->detectAmount($normalized),
                'currency' => $currency,
                'method' => $this->detectPaymentMethod($normalized),
                'paid_at' => $this->detectDate($normalized),
            ],
            'source' => 'fallback-regex',
        ];
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return trim(preg_replace('/[ \t]+/', ' ', $text) ?? '');
    }

    private function detectContractorName(string $text): string
    {
        $patterns = [
            '/(?:sprzedawca|seller|kontrahent|vendor)[:\s]+(.+)/iu',
            '/^([A-ZŁŚŻŹĆŃÓĘĄ][^\n]{3,80}(?:sp\. z o\.o\.|s\.a\.|ltd|llc)?)/imu',
        ];

        foreach ($patterns as $pattern) {
            $value = $this->match($pattern, $text);
            if ($value !== null) {
                return trim($value);
            }
        }

        return 'Nieznany kontrahent';
    }

    private function detectAddress(string $text): ?string
    {
        return $this->match('/(?:adres|address)[:\s]+(.+)/iu', $text);
    }

    private function detectNip(string $text): ?string
    {
        $nip = $this->match('/(?:NIP|VAT ID|Tax ID)[:\s]*([A-Z]{0,2}[\d\-\s]{10,15})/iu', $text);

        return $nip ? preg_replace('/\s+/', '', $nip) : null;
    }

    private function detectInvoiceNumber(string $text): ?string
    {
        return $this->match('/(?:faktura|invoice)\s*(?:nr|no|number)?[:\s#-]+([A-Z0-9\/\-]+)\b/iu', $text)
            ?? $this->match('/(?:nr|number)[:\s#-]+([A-Z0-9\/\-]+)\b/iu', $text);
    }

    private function detectDate(string $text): ?string
    {
        $date = $this->match('/(\d{4}[-\.]\d{2}[-\.]\d{2}|\d{2}[-\.]\d{2}[-\.]\d{4})/', $text);

        if ($date === null) {
            return null;
        }

        if (preg_match('/^\d{2}/', $date) === 1) {
            [$day, $month, $year] = preg_split('/[-\.]/', $date);
            return sprintf('%04d-%02d-%02d', (int) $year, (int) $month, (int) $day);
        }

        return str_replace('.', '-', $date);
    }

    private function detectAmount(string $text): ?float
    {
        $amount = $this->match('/(?:razem|suma|total|do zaplaty|amount due)[:\s]*([0-9\s]+[,.][0-9]{2})/iu', $text)
            ?? $this->match('/([0-9\s]+[,.][0-9]{2})\s*(?:PLN|EUR|USD|zl|zł)/iu', $text);

        return $amount ? $this->toFloat($amount) : null;
    }

    private function detectCurrency(string $text): string
    {
        if (Str::contains(Str::upper($text), 'EUR')) {
            return 'EUR';
        }

        if (Str::contains(Str::upper($text), 'USD')) {
            return 'USD';
        }

        return 'PLN';
    }

    private function detectPaymentMethod(string $text): ?string
    {
        $lower = Str::lower($text);

        return match (true) {
            Str::contains($lower, ['karta', 'card']) => 'card',
            Str::contains($lower, ['gotowka', 'gotówka', 'cash']) => 'cash',
            Str::contains($lower, ['przelew', 'transfer', 'bank']) => 'bank_transfer',
            default => null,
        };
    }

    private function detectItems(string $text, string $currency): array
    {
        $items = [];
        $lines = array_filter(array_map('trim', explode("\n", $text)));

        foreach ($lines as $line) {
            if (preg_match('/^(.{3,80}?)\s+(\d+(?:[,.]\d+)?)\s+([0-9\s]+[,.][0-9]{2})\s+([0-9\s]+[,.][0-9]{2})$/u', $line, $matches) !== 1) {
                continue;
            }

            $items[] = [
                'name' => trim($matches[1]),
                'quantity' => $this->toFloat($matches[2]) ?: 1.0,
                'unit_price' => $this->toFloat($matches[3]),
                'total' => $this->toFloat($matches[4]),
                'currency' => $currency,
            ];
        }

        if ($items !== []) {
            return $items;
        }

        return [[
            'name' => 'Pozycja z OCR',
            'quantity' => 1.0,
            'unit_price' => $this->detectAmount($text),
            'total' => $this->detectAmount($text),
            'currency' => $currency,
        ]];
    }

    private function match(string $pattern, string $text): ?string
    {
        if (preg_match($pattern, $text, $matches) !== 1) {
            return null;
        }

        return trim($matches[1]);
    }

    private function toFloat(string $value): float
    {
        $value = str_replace([' ', ','], ['', '.'], $value);

        return (float) $value;
    }
}
