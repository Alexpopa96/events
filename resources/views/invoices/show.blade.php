@php
    $statusLabels = ['pending' => 'În așteptare', 'paid' => 'Plătită', 'failed' => 'Eșuată', 'refunded' => 'Rambursată'];
    $status = $statusLabels[$invoice->status] ?? $invoice->status;
    $money = fn (float $value) => number_format($value, 2, ',', '.');
    $amount = $money((float) $invoice->amount);
    $net = $money($invoice->netAmount());
    $vat = $money($invoice->vatAmount());
    $vatRate = rtrim(rtrim(number_format((float) $invoice->vat_rate, 2, ',', ''), '0'), ',');

    // Invoices issued before the data was stored on them fall back to the current one.
    ['seller' => $seller, 'client' => $client] = $invoice->parties ?? $invoice->currentParties();
    $labels = [
        'cui' => 'CUI',
        'reg_com' => 'Reg. Com.',
        'address' => 'Adresă',
        'email' => 'Email',
        'phone' => 'Telefon',
        'bank' => 'Bancă',
        'iban' => 'IBAN',
    ];

    $plan = $invoice->plan_name;
    $period = $invoice->period_start && $invoice->period_end
        ? $invoice->period_start->format('d.m.Y').' – '.$invoice->period_end->format('d.m.Y')
        : null;
@endphp
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Factura fiscală {{ $invoice->number }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.55;
            color: #16132A;
            background: #ECEBF1;
            padding: 24px 12px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar { width: 210mm; max-width: 100%; margin: 0 auto 12px; display: flex; justify-content: flex-end; }
        .print-btn {
            padding: 9px 20px; border: none; border-radius: 999px; cursor: pointer;
            background: #5A18D6; color: #fff; font: inherit; font-weight: 600;
        }
        .sheet {
            width: 210mm; max-width: 100%; min-height: 297mm; margin: 0 auto; padding: 18mm 17mm 14mm;
            display: flex; flex-direction: column;
            background: #fff; border-top: 2mm solid #5A18D6; box-shadow: 0 12px 40px -16px rgba(22, 19, 42, .3);
        }

        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; }
        h1 { font-size: 24pt; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; }
        .number { margin-top: 2mm; font-size: 11pt; font-weight: 600; color: #5A18D6; }
        .meta { display: grid; grid-template-columns: max-content max-content; gap: 1px 14px; }
        .meta dt { color: #77738C; }
        .meta dd { text-align: right; font-weight: 600; }

        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 12mm; margin-top: 10mm; padding: 6mm 0; border-block: 1px solid #E8E6EF; overflow-wrap: anywhere; }
        .label { margin-bottom: 2mm; font-size: 7.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: .14em; color: #5A18D6; }
        .name { margin-bottom: 1.5mm; font-size: 12pt; font-weight: 700; }
        .parties p:not(.label):not(.name) { color: #55516B; }

        table { width: 100%; border-collapse: collapse; margin-top: 9mm; }
        th, td { padding: 3.5mm 2mm; text-align: left; vertical-align: top; }
        th:first-child, td:first-child { padding-left: 3mm; }
        th:last-child, td:last-child { padding-right: 3mm; }
        th { background: #F6F5F9; font-size: 7.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #77738C; vertical-align: middle; }
        td { border-bottom: 1px solid #E8E6EF; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        td strong { font-weight: 600; }
        td small { display: block; font-size: 8.5pt; color: #77738C; }

        .summary { align-self: flex-end; width: 82mm; margin-top: 6mm; display: grid; grid-template-columns: 1fr max-content; }
        .summary dt, .summary dd { padding: 1.5mm 4mm; }
        .summary dt { color: #77738C; }
        .summary dd { text-align: right; font-variant-numeric: tabular-nums; }
        .summary .grand { margin-top: 2mm; padding-block: 3.5mm; background: #F1ECFD; color: #5A18D6; font-size: 13pt; font-weight: 700; }
        .summary dt.grand { border-radius: 3mm 0 0 3mm; }
        .summary dd.grand { border-radius: 0 3mm 3mm 0; }

        .state { margin-top: 10mm; color: #55516B; }
        footer { margin-top: auto; padding-top: 4mm; border-top: 1px solid #E8E6EF; font-size: 8pt; color: #77738C; text-align: center; }

        @media screen and (max-width: 640px) {
            .sheet { padding: 20px 14px; }
            header { flex-direction: column; }
            .parties { grid-template-columns: 1fr; gap: 16px; }
            table { font-size: 8pt; }
            th, td, th:first-child, td:first-child, th:last-child, td:last-child { padding-left: 3px; padding-right: 3px; }
            th { letter-spacing: 0; }
            th.num { white-space: normal; }
            .summary { width: 100%; }
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            /* A hair under 297mm, so rounding never spills onto a second page. */
            .sheet { min-height: 296mm; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="print-btn" onclick="window.print()">Descarcă / printează PDF</button>
    </div>

    <main class="sheet">
        <header>
            <div>
                <h1>Factură fiscală</h1>
                <p class="number">{{ $invoice->number }}</p>
            </div>
            <dl class="meta">
                <dt>Data emiterii</dt>
                <dd>{{ $invoice->issued_at?->format('d.m.Y') ?? '—' }}</dd>
                <dt>Monedă</dt>
                <dd>{{ $invoice->currency }}</dd>
            </dl>
        </header>

        <section class="parties">
            @foreach (['Furnizor' => $seller, 'Client' => $client] as $role => $party)
                <div>
                    <p class="label">{{ $role }}</p>
                    <p class="name">{{ $party['name'] }}</p>
                    @foreach ($labels as $field => $label)
                        @if (! empty($party[$field]))
                            <p>{{ $label }}: {{ $party[$field] }}</p>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </section>

        <table>
            <thead>
                <tr>
                    <th>Nr.</th>
                    <th>Denumirea serviciului</th>
                    <th>U.M.</th>
                    <th class="num">Cant.</th>
                    <th class="num">Preț unitar<br>fără TVA</th>
                    <th class="num">Valoare</th>
                    <th class="num">TVA {{ $vatRate }}%</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>
                        <strong>{{ $invoice->description ?? 'Abonament'.($plan ? ' — plan '.$plan : '') }}</strong>
                        @if ($period)
                            <small>Perioada {{ $period }}</small>
                        @endif
                    </td>
                    <td>buc</td>
                    <td class="num">1</td>
                    <td class="num">{{ $net }}</td>
                    <td class="num">{{ $net }}</td>
                    <td class="num">{{ $vat }}</td>
                </tr>
            </tbody>
        </table>

        <dl class="summary">
            <dt>Total fără TVA</dt>
            <dd>{{ $net }} {{ $invoice->currency }}</dd>
            <dt>TVA {{ $vatRate }}%</dt>
            <dd>{{ $vat }} {{ $invoice->currency }}</dd>
            <dt class="grand">Total de plată</dt>
            <dd class="grand">{{ $amount }} {{ $invoice->currency }}</dd>
        </dl>

        <p class="state">
            Stare: <strong>{{ $status }}</strong>{{ $invoice->paid_at ? ' la data de '.$invoice->paid_at->format('d.m.Y') : '' }}
        </p>

        @if ($seller['footer_note'])
            <footer>{{ $seller['footer_note'] }}</footer>
        @endif
    </main>
</body>
</html>
