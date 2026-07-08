<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvoiceUiTest extends TestCase
{
    public function test_homepage_shows_invoice_upload_ui(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Upload faktury lub paragonu')
            ->assertSee('/api/invoices/upload');
    }
}
