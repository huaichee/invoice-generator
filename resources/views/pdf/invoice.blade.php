@php
    /** @var \App\Models\Invoice $invoice */
    $money = fn (int $cents): string => $invoice->currency.' '.number_format($cents / 100, 2);
    $quantity = fn (string $value): string => rtrim(rtrim($value, '0'), '.');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #1f2937; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .muted { color: #6b7280; }
        .label { font-size: 7.5pt; letter-spacing: 0.08em; text-transform: uppercase; color: #6b7280; margin-bottom: 3pt; }
        .title { font-size: 22pt; font-weight: bold; letter-spacing: 0.04em; color: #111827; }
        .number { font-size: 11pt; color: #374151; margin-top: 2pt; }
        .party-name { font-weight: bold; font-size: 10.5pt; color: #111827; }
        .header td { padding-bottom: 22pt; }
        .meta td { padding-bottom: 20pt; }
        .meta .dates td { padding: 0 0 3pt 0; }
        .items th { font-size: 7.5pt; letter-spacing: 0.08em; text-transform: uppercase; color: #6b7280; font-weight: normal; text-align: left; padding: 6pt 6pt; border-bottom: 1.2pt solid #111827; }
        .items td { padding: 7pt 6pt; border-bottom: 0.6pt solid #e5e7eb; }
        .items .num { text-align: right; white-space: nowrap; }
        .items .index { width: 18pt; color: #9ca3af; }
        .totals { width: 46%; margin-left: 54%; margin-top: 10pt; }
        .totals td { padding: 4pt 6pt; }
        .totals .num { text-align: right; white-space: nowrap; }
        .totals .grand td { border-top: 1.2pt solid #111827; padding-top: 7pt; font-weight: bold; font-size: 11pt; color: #111827; }
        .section { margin-top: 24pt; }
        .appendices { margin: 0; padding-left: 14pt; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width: 50%;">
                <div class="title">INVOICE</div>
                <div class="number">{{ $invoice->number }}</div>
            </td>
            <td style="width: 50%; text-align: right;">
                <div class="party-name">{{ $invoice->from_name }}</div>
                @if ($invoice->from_details)
                    <div class="muted">{!! nl2br(e($invoice->from_details)) !!}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td style="width: 55%;">
                <div class="label">Bill to</div>
                <div class="party-name">{{ $invoice->bill_to_name }}</div>
                @if ($invoice->bill_to_details)
                    <div class="muted">{!! nl2br(e($invoice->bill_to_details)) !!}</div>
                @endif
            </td>
            <td style="width: 45%;">
                <table class="dates">
                    <tr>
                        <td class="muted">Issue date</td>
                        <td style="text-align: right;">{{ $invoice->issue_date->format('j M Y') }}</td>
                    </tr>
                    @if ($invoice->due_date)
                        <tr>
                            <td class="muted">Due date</td>
                            <td style="text-align: right;">{{ $invoice->due_date->format('j M Y') }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="muted">Amount due</td>
                        <td style="text-align: right; font-weight: bold;">{{ $money($invoice->totalInCents()) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th class="index">#</th>
                <th>Description</th>
                <th class="num">Qty</th>
                <th class="num">Unit price</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td class="index">{{ $loop->iteration }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ $quantity($item->quantity) }}</td>
                    <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="num">{{ number_format($item->lineTotalInCents() / 100, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="muted">Subtotal</td>
            <td class="num">{{ $money($invoice->subtotalInCents()) }}</td>
        </tr>
        @if ((float) $invoice->tax_rate > 0)
            <tr>
                <td class="muted">Tax ({{ $quantity($invoice->tax_rate) }}%)</td>
                <td class="num">{{ $money($invoice->taxInCents()) }}</td>
            </tr>
        @endif
        <tr class="grand">
            <td>Total</td>
            <td class="num">{{ $money($invoice->totalInCents()) }}</td>
        </tr>
    </table>

    @if ($invoice->notes)
        <div class="section">
            <div class="label">Notes</div>
            <div>{!! nl2br(e($invoice->notes)) !!}</div>
        </div>
    @endif

    @if ($invoice->appendices->isNotEmpty())
        <div class="section">
            <div class="label">Appendices</div>
            <ol class="appendices">
                @foreach ($invoice->appendices as $appendix)
                    <li>{{ $appendix->file_name }}</li>
                @endforeach
            </ol>
        </div>
    @endif
</body>
</html>
