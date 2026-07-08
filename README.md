# SMF Young Tech Challenge

Laravel REST API for invoice and receipt OCR. The project supports CRUD operations, PDF/JPG/PNG upload, open-source OCR extraction, AI-assisted categorisation with Ollama, SQLite persistence and Swagger documentation.

## Quick Start With Docker

```bash
docker compose up --build
```

The API will be available at `http://localhost:8000/api`.

Useful endpoints:

- Upload UI: `http://localhost:8000`
- Swagger UI: `http://localhost:8000/api/documentation`
- OpenAPI JSON: `http://localhost:8000/api/openapi.json`
- Invoice list: `GET http://localhost:8000/api/invoices`
- Upload: `POST http://localhost:8000/api/invoices/upload`

Upload example:

```bash
curl -X POST http://localhost:8000/api/invoices/upload \
  -F "file=@docs/sample-invoice.pdf"
```

Run tests in Docker:

```bash
docker compose run --rm app php artisan test
```

## Local Setup

Install local dependencies:

- PHP 8.3 with `pdo_sqlite`
- Composer 2
- SQLite
- Tesseract OCR with Polish and English language data
- Poppler utilities, especially `pdftotext`

Then run:

```bash
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan serve
```

If `pdftotext` is installed in a non-standard location, set `PDFTOTEXT_PATH` in `.env`.

## Architecture

- `routes/api.php` exposes public REST endpoints for invoice CRUD, upload and documentation.
- `routes/web.php` exposes a small upload UI at `/` for manually sending PDF/JPG/PNG invoices.
- `InvoiceTextExtractor` extracts text from PDF with `smalot/pdfparser`, falls back to `spatie/pdf-to-text`, and uses `thiagoalessio/tesseract_ocr` for images.
- `InvoiceExtractionAgent` tries Ollama when `AI_PROVIDER=ollama`; invalid responses or connection errors fall back to `InvoiceFallbackParser`.
- `InvoicePersister` stores extracted contractor, invoice, item and payment data in SQLite in one transaction.
- `docs/openapi.json` is served by `/api/openapi.json` and rendered by `/api/documentation`.

## AI Configuration

Default `.env.example` values:

```dotenv
AI_PROVIDER=ollama
OLLAMA_URL=http://host.docker.internal:11434
OLLAMA_MODEL=llama3.1
```

To use Ollama locally:

```bash
ollama pull llama3.1
ollama serve
```

The API still works without Ollama because it falls back to deterministic regex extraction.

## Data Model

The SQLite schema is intentionally small:

- `contractors`: name, address, NIP
- `invoices`: number, date, file metadata, OCR text, extraction JSON, processing status
- `invoice_items`: name, quantity, unit price, total, currency
- `payments`: amount, currency, method, paid date

## Example Payload

```json
{
  "number": "FV/1/2026",
  "issued_at": "2026-07-08",
  "contractor": {
    "name": "Demo Sp. z o.o.",
    "nip": "1234567890",
    "address": "ul. Testowa 1, Warszawa"
  },
  "items": [
    {
      "name": "Usługa OCR",
      "quantity": 2,
      "unit_price": 100,
      "total": 200,
      "currency": "PLN"
    }
  ],
  "payment": {
    "amount": 200,
    "currency": "PLN",
    "method": "bank_transfer",
    "paid_at": "2026-07-08"
  }
}
```

## Repository

Target public repository name: `smf-young-tech-challenge`.

```bash
git init
git add .
git commit -m "Implement invoice OCR API challenge"
gh repo create smf-young-tech-challenge --public --source=. --remote=origin --push
```
