<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:challenge', function (): void {
    $this->info('SMF Young Tech Challenge invoice OCR API');
})->purpose('Show challenge project information');
