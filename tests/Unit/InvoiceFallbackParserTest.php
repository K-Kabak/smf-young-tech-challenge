<?php

namespace Tests\Unit;

use App\Services\InvoiceFallbackParser;
use PHPUnit\Framework\TestCase;

class InvoiceFallbackParserTest extends TestCase
{
    public function test_parser_extracts_basic_invoice_fields(): void
    {
        $text = <<<TEXT
Sprzedawca: Demo Sp. z o.o.
Adres: ul. Testowa 1, Warszawa
NIP: 123-456-78-90
Faktura nr FV/7/2026
Data wystawienia: 08.07.2026
Usługa OCR 2 100,00 200,00
Do zaplaty: 200,00 PLN
Metoda platnosci: przelew
TEXT;

        $result = (new InvoiceFallbackParser())->parse($text);

        self::assertSame('Demo Sp. z o.o.', $result['contractor']['name']);
        self::assertSame('123-456-78-90', $result['contractor']['nip']);
        self::assertSame('FV/7/2026', $result['invoice']['number']);
        self::assertSame('2026-07-08', $result['invoice']['issued_at']);
        self::assertSame(200.0, $result['payment']['amount']);
        self::assertSame('bank_transfer', $result['payment']['method']);
        self::assertSame('Usługa OCR', $result['items'][0]['name']);
    }
}
