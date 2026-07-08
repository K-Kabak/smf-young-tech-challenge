<?php

namespace App\Http\Controllers;

use App\Http\Resources\InvoiceResource;
use App\Models\Contractor;
use App\Models\Invoice;
use App\Services\InvoiceExtractionAgent;
use App\Services\InvoicePersister;
use App\Services\InvoiceTextExtractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return InvoiceResource::collection(
            Invoice::query()
                ->with(['contractor', 'items', 'payment'])
                ->latest()
                ->paginate(15)
        );
    }

    public function store(Request $request, InvoicePersister $persister): InvoiceResource
    {
        $validated = $request->validate($this->rules());

        $extraction = [
            'contractor' => $validated['contractor'],
            'invoice' => [
                'number' => $validated['number'] ?? null,
                'issued_at' => $validated['issued_at'] ?? null,
            ],
            'items' => $validated['items'] ?? [],
            'payment' => $validated['payment'] ?? [],
            'source' => 'manual-api',
        ];

        $invoice = $persister->fromExtraction($extraction, [
            'status' => Invoice::STATUS_PROCESSED,
            'ocr_text' => $validated['ocr_text'] ?? null,
        ]);

        return new InvoiceResource($invoice);
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        return new InvoiceResource($invoice->load(['contractor', 'items', 'payment']));
    }

    public function update(Request $request, Invoice $invoice): InvoiceResource
    {
        $validated = $request->validate($this->rules(requiredContractor: false));

        DB::transaction(function () use ($invoice, $validated): void {
            if (isset($validated['contractor'])) {
                $contractor = $invoice->contractor ?: new Contractor();
                $contractor->fill($validated['contractor']);
                $contractor->save();
                $invoice->contractor()->associate($contractor);
            }

            $invoice->fill([
                'number' => $validated['number'] ?? $invoice->number,
                'issued_at' => $validated['issued_at'] ?? $invoice->issued_at,
                'ocr_text' => $validated['ocr_text'] ?? $invoice->ocr_text,
            ])->save();

            if (array_key_exists('items', $validated)) {
                $invoice->items()->delete();
                foreach ($validated['items'] as $item) {
                    $invoice->items()->create($item);
                }
            }

            if (array_key_exists('payment', $validated)) {
                $invoice->payment()->delete();
                $invoice->payment()->create($validated['payment']);
            }
        });

        return new InvoiceResource($invoice->refresh()->load(['contractor', 'items', 'payment']));
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        $invoice->delete();

        return response()->json(status: 204);
    }

    public function upload(
        Request $request,
        InvoiceTextExtractor $textExtractor,
        InvoiceExtractionAgent $agent,
        InvoicePersister $persister,
    ): JsonResponse|InvoiceResource {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $validated['file'];
        $storedPath = $file->store('invoices');

        try {
            $ocrText = $textExtractor->extractUploadedFile($file, $storedPath);
            $extraction = $agent->extract($ocrText);
            $invoice = $persister->fromExtraction($extraction, [
                'file_path' => $storedPath,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'ocr_text' => $ocrText,
            ]);

            return new InvoiceResource($invoice);
        } catch (\Throwable $exception) {
            $invoice = Invoice::create([
                'file_path' => $storedPath,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'status' => Invoice::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Invoice file was saved, but OCR processing failed.',
                'invoice' => new InvoiceResource($invoice->load(['contractor', 'items', 'payment'])),
            ], 422);
        }
    }

    public function documentation(): Response
    {
        $html = <<<'HTML'
<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <title>SMF Young Tech Challenge API</title>
  <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
  <script>
    SwaggerUIBundle({ url: '/api/openapi.json', dom_id: '#swagger-ui' });
  </script>
</body>
</html>
HTML;

        return response($html)->header('Content-Type', 'text/html');
    }

    public function openapi(): JsonResponse
    {
        return response()->json(json_decode(file_get_contents(base_path('docs/openapi.json')), true));
    }

    private function rules(bool $requiredContractor = true): array
    {
        $contractorRule = $requiredContractor ? 'required' : 'sometimes';

        return [
            'number' => ['nullable', 'string', 'max:255'],
            'issued_at' => ['nullable', 'date'],
            'ocr_text' => ['nullable', 'string'],
            'contractor' => [$contractorRule, 'array'],
            'contractor.name' => [$requiredContractor ? 'required' : 'sometimes', 'string', 'max:255'],
            'contractor.nip' => ['nullable', 'string', 'max:32'],
            'contractor.address' => ['nullable', 'string', 'max:255'],
            'items' => ['sometimes', 'array'],
            'items.*.name' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.total' => ['nullable', 'numeric', 'min:0'],
            'items.*.currency' => ['nullable', 'string', 'size:3'],
            'payment' => ['sometimes', 'array'],
            'payment.amount' => ['nullable', 'numeric', 'min:0'],
            'payment.currency' => ['nullable', 'string', 'size:3'],
            'payment.method' => ['nullable', 'string', 'max:64'],
            'payment.paid_at' => ['nullable', 'date'],
        ];
    }
}
