<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upload faktury | SMF Young Tech Challenge</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #172033;
            background: #f5f7fb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
        }

        main {
            width: min(1120px, calc(100% - 32px));
            margin: 0 auto;
            padding: 32px 0;
        }

        header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
            margin-bottom: 24px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: clamp(28px, 4vw, 42px);
            line-height: 1.05;
        }

        p {
            margin: 0;
            color: #556174;
        }

        a {
            color: #1f5eff;
            text-decoration: none;
            font-weight: 700;
        }

        .layout {
            display: grid;
            grid-template-columns: minmax(0, 420px) minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }

        .panel,
        .invoice {
            background: #ffffff;
            border: 1px solid #dde4ef;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(23, 32, 51, 0.07);
        }

        .panel {
            padding: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
        }

        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 1px dashed #aeb9ca;
            border-radius: 8px;
            background: #f8faff;
        }

        button {
            width: 100%;
            margin-top: 14px;
            padding: 12px 16px;
            border: 0;
            border-radius: 8px;
            color: #ffffff;
            background: #1f5eff;
            font-weight: 800;
            cursor: pointer;
        }

        button:disabled {
            cursor: wait;
            opacity: 0.7;
        }

        .message {
            margin-top: 14px;
            padding: 12px;
            border-radius: 8px;
            display: none;
        }

        .message.ok {
            display: block;
            color: #0f5132;
            background: #d1e7dd;
        }

        .message.error {
            display: block;
            color: #842029;
            background: #f8d7da;
        }

        .result {
            margin-top: 18px;
            display: none;
        }

        .result.visible {
            display: block;
        }

        dl {
            margin: 12px 0 0;
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 8px 12px;
        }

        dt {
            color: #6c7688;
            font-weight: 700;
        }

        dd {
            margin: 0;
        }

        .list {
            display: grid;
            gap: 12px;
        }

        .invoice {
            padding: 16px;
        }

        .invoice h2 {
            margin: 0 0 8px;
            font-size: 18px;
        }

        .meta {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .pill {
            padding: 4px 8px;
            border-radius: 999px;
            background: #eef3ff;
            color: #244075;
            font-size: 13px;
            font-weight: 700;
        }

        .empty {
            padding: 24px;
            text-align: center;
            color: #6c7688;
        }

        @media (max-width: 820px) {
            header,
            .layout {
                display: block;
            }

            header nav {
                margin-top: 12px;
            }

            .list {
                margin-top: 20px;
            }
        }
    </style>
</head>
<body>
<main>
    <header>
        <div>
            <h1>Upload faktury lub paragonu</h1>
            <p>Prześlij PDF, JPG albo PNG. Aplikacja zapisze plik, wykona OCR i pokaże wyciągnięte dane.</p>
        </div>
        <nav>
            <a href="/api/documentation">Swagger API</a>
        </nav>
    </header>

    <section class="layout">
        <div class="panel">
            <form id="upload-form">
                <label for="invoice-file">Plik faktury/paragonu</label>
                <input id="invoice-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                <button id="upload-button" type="submit">Wyślij i przetwórz</button>
            </form>

            <div id="message" class="message"></div>

            <section id="result" class="result">
                <h2>Ostatni wynik</h2>
                <dl>
                    <dt>Numer</dt>
                    <dd id="result-number">-</dd>
                    <dt>Status</dt>
                    <dd id="result-status">-</dd>
                    <dt>Kontrahent</dt>
                    <dd id="result-contractor">-</dd>
                    <dt>Kwota</dt>
                    <dd id="result-payment">-</dd>
                    <dt>Plik</dt>
                    <dd id="result-file">-</dd>
                </dl>
            </section>
        </div>

        <div>
            <div class="panel" style="margin-bottom: 14px;">
                <strong>Zapisane faktury</strong>
            </div>
            <div id="invoice-list" class="list">
                <div class="panel empty">Ładowanie...</div>
            </div>
        </div>
    </section>
</main>

<script>
    const form = document.querySelector('#upload-form');
    const button = document.querySelector('#upload-button');
    const message = document.querySelector('#message');
    const list = document.querySelector('#invoice-list');
    const result = document.querySelector('#result');

    function setMessage(text, type) {
        message.textContent = text;
        message.className = `message ${type}`;
    }

    function clearMessage() {
        message.textContent = '';
        message.className = 'message';
    }

    function money(payment) {
        if (!payment || payment.amount === null || payment.amount === undefined) {
            return '-';
        }

        return `${payment.amount} ${payment.currency || 'PLN'}`;
    }

    function showResult(invoice) {
        document.querySelector('#result-number').textContent = invoice.number || '-';
        document.querySelector('#result-status').textContent = invoice.status || '-';
        document.querySelector('#result-contractor').textContent = invoice.contractor?.name || '-';
        document.querySelector('#result-payment').textContent = money(invoice.payment);
        document.querySelector('#result-file').textContent = invoice.original_filename || invoice.file_path || '-';
        result.classList.add('visible');
    }

    function invoiceCard(invoice) {
        const contractor = invoice.contractor?.name || 'Nieznany kontrahent';
        const number = invoice.number || `Faktura #${invoice.id}`;
        const itemCount = Array.isArray(invoice.items) ? invoice.items.length : 0;

        return `
            <article class="invoice">
                <h2>${number}</h2>
                <p>${contractor}</p>
                <div class="meta">
                    <span class="pill">${invoice.status}</span>
                    <span class="pill">${money(invoice.payment)}</span>
                    <span class="pill">${itemCount} pozycji</span>
                    <span class="pill">${invoice.issued_at || 'brak daty'}</span>
                </div>
            </article>
        `;
    }

    async function loadInvoices() {
        const response = await fetch('/api/invoices');
        const payload = await response.json();
        const invoices = payload.data || [];

        list.innerHTML = invoices.length
            ? invoices.map(invoiceCard).join('')
            : '<div class="panel empty">Brak zapisanych faktur.</div>';
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearMessage();
        button.disabled = true;
        button.textContent = 'Przetwarzanie...';

        try {
            const data = new FormData(form);
            const response = await fetch('/api/invoices/upload', {
                method: 'POST',
                body: data,
                headers: {Accept: 'application/json'},
            });
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Nie udało się przetworzyć pliku.');
            }

            setMessage('Plik zapisany i przetworzony.', 'ok');
            showResult(payload.data);
            form.reset();
            await loadInvoices();
        } catch (error) {
            setMessage(error.message, 'error');
        } finally {
            button.disabled = false;
            button.textContent = 'Wyślij i przetwórz';
        }
    });

    loadInvoices().catch(() => {
        list.innerHTML = '<div class="panel empty">Nie udało się pobrać listy faktur.</div>';
    });
</script>
</body>
</html>
