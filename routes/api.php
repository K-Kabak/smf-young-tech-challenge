<?php

use App\Http\Controllers\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::get('/documentation', [InvoiceController::class, 'documentation']);
Route::get('/openapi.json', [InvoiceController::class, 'openapi']);
Route::post('/invoices/upload', [InvoiceController::class, 'upload']);
Route::apiResource('invoices', InvoiceController::class);
