# SMF Young Tech Challenge

## Opis Repozytorium

Publiczne repozytorium z aplikacją Laravel do przetwarzania faktur i paragonów. Projekt prezentuje pełny przepływ backendowy: CRUD faktur, upload plików PDF/JPG/PNG, zapis pliku na serwerze, ekstrakcję tekstu OCR z użyciem narzędzi open-source, prostego agenta AI do kategoryzacji danych oraz zapis wyników w SQLite. Aplikacja zawiera REST API z dokumentacją Swagger/OpenAPI, prosty interfejs uploadu, konfigurację Docker i testy automatyczne.

Prosta aplikacja Laravel przygotowana jako zadanie wstępne. Projekt umożliwia przesyłanie faktur lub paragonów w formacie PDF/JPG/PNG, wykonuje OCR przy użyciu rozwiązań open-source, przetwarza odczytany tekst przez prostego agenta AI i zapisuje ustrukturyzowane dane w bazie SQLite.

Repozytorium zawiera REST API, dokumentację Swagger/OpenAPI, prosty interfejs uploadu, Docker oraz testy.

## Najważniejsze Funkcje

- CRUD faktur przez REST API.
- Upload plików PDF, JPG, JPEG i PNG.
- Zapis przesłanego pliku na serwerze w storage Laravel.
- OCR oparty o biblioteki i narzędzia open-source: `smalot/pdfparser`, `spatie/pdf-to-text`, `thiagoalessio/tesseract_ocr`, Tesseract OCR i Poppler.
- Agent AI oparty o Ollama z fallbackiem regex, żeby aplikacja działała także bez uruchomionego modelu lokalnego.
- SQLite jako domyślna baza danych.
- Swagger UI pod `/api/documentation`.
- Prosty UI do uploadu faktury pod `/`.
- Testy feature i unit.

## Szybkie Uruchomienie Przez Docker

Wymagania:

- Docker Desktop
- Git

Uruchom projekt:

```powershell
cd C:\Users\kacpe\Documents\smf-young-tech-challenge
docker compose up -d --build
```

Aplikacja będzie dostępna pod:

```text
http://localhost:8000
```

Przydatne adresy:

- UI uploadu: `http://localhost:8000`
- Swagger UI: `http://localhost:8000/api/documentation`
- OpenAPI JSON: `http://localhost:8000/api/openapi.json`
- Lista faktur: `GET http://localhost:8000/api/invoices`
- Upload pliku: `POST http://localhost:8000/api/invoices/upload`

Zatrzymanie aplikacji:

```powershell
docker compose down
```

## Sprawdzenie Działania

Uruchom testy:

```powershell
docker compose run --rm app php artisan test
```

Oczekiwany wynik:

```text
Tests: 6 passed
```

Sprawdź upload przykładowej faktury:

```powershell
curl.exe -X POST http://localhost:8000/api/invoices/upload -F "file=@docs/sample-invoice.pdf"
```

W poprawnej odpowiedzi powinny pojawić się m.in.:

```json
{
  "status": "processed",
  "number": "FV/7/2026",
  "original_filename": "sample-invoice.pdf"
}
```

Sprawdź listę zapisanych faktur:

```powershell
curl.exe http://localhost:8000/api/invoices
```

## Prosty Interfejs Użytkownika

Pod adresem:

```text
http://localhost:8000
```

znajduje się prosty UI, który pozwala:

- wybrać plik faktury lub paragonu,
- przesłać PDF/JPG/PNG do API,
- zobaczyć wynik przetwarzania OCR,
- zobaczyć ostatnie zapisane faktury,
- przejść do dokumentacji Swagger.

UI korzysta z tego samego endpointu, co API:

```text
POST /api/invoices/upload
```

## REST API

Główne endpointy:

| Metoda | Endpoint | Opis |
| --- | --- | --- |
| `GET` | `/api/invoices` | Lista faktur |
| `POST` | `/api/invoices` | Ręczne utworzenie faktury |
| `GET` | `/api/invoices/{invoice}` | Szczegóły faktury |
| `PATCH` | `/api/invoices/{invoice}` | Aktualizacja faktury |
| `DELETE` | `/api/invoices/{invoice}` | Usunięcie faktury |
| `POST` | `/api/invoices/upload` | Upload PDF/JPG/PNG i uruchomienie OCR |
| `GET` | `/api/documentation` | Swagger UI |
| `GET` | `/api/openapi.json` | Specyfikacja OpenAPI |

Przykład ręcznego utworzenia faktury:

```powershell
curl.exe -X POST http://localhost:8000/api/invoices `
  -H "Content-Type: application/json" `
  -d "{\"number\":\"FV/1/2026\",\"issued_at\":\"2026-07-08\",\"contractor\":{\"name\":\"Demo Sp. z o.o.\",\"nip\":\"1234567890\",\"address\":\"ul. Testowa 1, Warszawa\"},\"items\":[{\"name\":\"Usluga OCR\",\"quantity\":2,\"unit_price\":100,\"total\":200,\"currency\":\"PLN\"}],\"payment\":{\"amount\":200,\"currency\":\"PLN\",\"method\":\"bank_transfer\",\"paid_at\":\"2026-07-08\"}}"
```

## OCR I Agent AI

Przetwarzanie uploadu działa synchronicznie:

1. Użytkownik wysyła plik PDF/JPG/PNG.
2. Plik jest zapisywany w storage Laravel.
3. Aplikacja próbuje odczytać tekst:
   - PDF tekstowy: `smalot/pdfparser`,
   - fallback PDF: `spatie/pdf-to-text` i Poppler `pdftotext`,
   - obraz JPG/PNG: Tesseract OCR przez `thiagoalessio/tesseract_ocr`.
4. Tekst OCR trafia do `InvoiceExtractionAgent`.
5. Agent próbuje użyć Ollama, jeśli jest dostępna.
6. Jeśli Ollama nie działa lub zwróci niepoprawny JSON, aplikacja używa fallback parsera regex.
7. Dane są zapisywane w SQLite jako kontrahent, faktura, pozycje i płatność.

Domyślna konfiguracja AI:

```dotenv
AI_PROVIDER=ollama
OLLAMA_URL=http://host.docker.internal:11434
OLLAMA_MODEL=llama3.1
```

Uruchomienie Ollama lokalnie jest opcjonalne:

```powershell
ollama pull llama3.1
ollama serve
```

Aplikacja działa także bez Ollama dzięki fallbackowi regex.

## Model Danych

Baza SQLite zawiera minimalny schemat wymagany w zadaniu:

- `contractors`: nazwa, adres, NIP,
- `invoices`: numer, data, ścieżka pliku, oryginalna nazwa pliku, MIME type, status, tekst OCR, dane ekstrakcji JSON, błąd,
- `invoice_items`: nazwa pozycji, ilość, cena jednostkowa, wartość, waluta,
- `payments`: kwota, waluta, metoda płatności, data płatności.

Domyślna baza:

```text
database/database.sqlite
```

## Konfiguracja Lokalna Bez Dockera

Docker jest rekomendowaną ścieżką uruchomienia. Jeśli chcesz uruchomić projekt lokalnie bez kontenera, zainstaluj:

- PHP 8.3 z rozszerzeniem `pdo_sqlite`,
- Composer 2,
- SQLite,
- Tesseract OCR z językami `pol` i `eng`,
- Poppler utilities, w szczególności `pdftotext`.

Następnie:

```bash
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan serve
```

Jeśli `pdftotext` znajduje się w innym miejscu, ustaw w `.env`:

```dotenv
PDFTOTEXT_PATH=/sciezka/do/pdftotext
```

## Struktura Projektu

Najważniejsze elementy:

- `routes/web.php`: prosty UI uploadu pod `/`.
- `routes/api.php`: endpointy REST API i dokumentacji.
- `app/Http/Controllers/InvoiceController.php`: obsługa CRUD, uploadu i dokumentacji.
- `app/Services/InvoiceTextExtractor.php`: ekstrakcja tekstu z PDF/JPG/PNG.
- `app/Services/InvoiceExtractionAgent.php`: integracja z Ollama i fallbackiem.
- `app/Services/InvoiceFallbackParser.php`: deterministyczna ekstrakcja danych regex.
- `app/Services/InvoicePersister.php`: zapis danych w transakcji.
- `docs/openapi.json`: dokumentacja OpenAPI.
- `docs/sample-invoice.pdf`: przykładowa faktura testowa.

## Testy

Projekt zawiera:

- test CRUD faktur,
- test uploadu z mockiem OCR/AI,
- test prostego UI,
- test endpointów dokumentacji,
- test fallback parsera,
- test fallbacku agenta AI.

Uruchomienie:

```powershell
docker compose run --rm app php artisan test
```

## Checklist Wymagań

| Wymaganie | Status |
| --- | --- |
| CRUD Laravel | Spełnione |
| Upload PDF/JPG/PNG | Spełnione |
| Zapis pliku na serwerze | Spełnione |
| OCR open-source dla PHP | Spełnione |
| Kategoryzacja danych + agent AI | Spełnione |
| SQLite | Spełnione |
| REST API + Swagger | Spełnione |
| README | Spełnione |
| `.env.example` | Spełnione |
| Przykładowa faktura testowa | Spełnione |
| Docker | Punkt dodatkowy spełniony |
| Testy | Punkt dodatkowy spełniony |
| Prosty UI | Punkt dodatkowy spełniony |
| Kolejki OCR | Niezaimplementowane, poza zakresem |
| Autoryzacja | Niezaimplementowane, poza zakresem |

## Publikacja

Repozytorium docelowe:

```text
https://github.com/K-Kabak/smf-young-tech-challenge
```

Przykładowe komendy publikacji:

```bash
git add .
git commit -m "Dodaj aplikację Laravel do OCR faktur i ekstrakcji danych"
git push
```
