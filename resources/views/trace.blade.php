<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Traceability — {{ $export->po_number ?? 'Export #'.$export->id }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-sans-serif, system-ui, Arial, sans-serif; color: #1f2937; margin: 0; padding: 32px; background: #f3f4f6; }
        .sheet { max-width: 1000px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        .brand { font-size: 13px; letter-spacing: .15em; text-transform: uppercase; color: #b45309; font-weight: 700; }
        h1 { font-size: 24px; margin: 4px 0 2px; }
        .sub { color: #6b7280; margin-bottom: 24px; }
        .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px 24px; margin-bottom: 28px;
                padding: 16px; background: #fafaf9; border: 1px solid #e7e5e4; border-radius: 6px; }
        .meta div span { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #9ca3af; }
        .meta div strong { font-size: 15px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { text-align: left; padding: 9px 10px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        thead th { background: #1c1917; color: #fff; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
        tbody tr:nth-child(even) { background: #fafafa; }
        .chain { color: #6b7280; font-size: 12px; }
        .chain b { color: #1f2937; }
        .pill { display: inline-block; padding: 1px 8px; border-radius: 999px; background: #ecfccb; color: #3f6212; font-size: 11px; }
        .pill.raw { background: #e5e7eb; color: #374151; }
        .actions { max-width: 1000px; margin: 0 auto 16px; text-align: right; }
        .btn { background: #b45309; color: #fff; border: 0; padding: 9px 18px; border-radius: 6px; cursor: pointer; font-size: 14px; }
        .foot { margin-top: 28px; font-size: 11px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 12px; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; max-width: none; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button class="btn" onclick="window.print()">Print / Save PDF</button>
    </div>

    <div class="sheet">
        <div class="brand">{{ config('company.name') }}</div>
        <h1>Traceability Certificate</h1>
        <div class="sub">Farm-to-container record for export order {{ $export->po_number ? 'PO '.$export->po_number : '#'.$export->id }}</div>

        <div class="meta">
            <div><span>Customer</span><strong>{{ $export->customer?->name ?? '—' }}</strong></div>
            <div><span>Destination</span><strong>{{ $export->customer?->location ?? '—' }}</strong></div>
            <div><span>Order date</span><strong>{{ optional($export->ordered_on)->format('Y-m-d') ?? '—' }}</strong></div>
            <div><span>Shipment date</span><strong>{{ optional($export->shipped_on)->format('Y-m-d') ?? '—' }}</strong></div>
            <div><span>Purchase Order</span><strong>{{ $export->po_number ?? '—' }}</strong></div>
            <div><span>Certificate of Analysis</span><strong>{{ $export->coa_number ?? '—' }}</strong></div>
            <div><span>Bill of Lading</span><strong>{{ $export->bol_number ?? '—' }}</strong></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Container</th>
                    <th>Seal</th>
                    <th>Serial</th>
                    <th>Qty (kg)</th>
                    <th>Product</th>
                    <th>Traceability chain</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($traces as $t)
                    <tr>
                        <td><strong>{{ $t['container'] ?? '—' }}</strong></td>
                        <td>{{ $t['seal'] ?? '—' }}</td>
                        <td>{{ $t['serial'] ?? '—' }}</td>
                        <td>{{ number_format((float) $t['quantity'], 2) }}</td>
                        <td>{{ $t['product'] ?? '—' }}</td>
                        <td class="chain">
                            <span class="pill {{ $t['source_kind'] === 'Raw batch' ? 'raw' : '' }}">{{ $t['source_kind'] }}</span>
                            <b>{{ $t['source_code'] }}</b>
                            @if ($t['source_kind'] === 'Processed lot' && $t['raw_code'])
                                ← raw batch <b>{{ $t['raw_code'] }}</b>
                            @endif
                            <br>
                            Vendor <b>{{ $t['vendor'] ?? '—' }}</b>
                            @if ($t['origin']) · origin <b>{{ $t['origin'] }}</b> @endif
                            @if ($t['truck']) · truck <b>{{ $t['truck'] }}</b> @endif
                            @if ($t['harvest']) · harvested <b>{{ \Illuminate\Support\Carbon::parse($t['harvest'])->format('Y-m-d') }}</b> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:#9ca3af;padding:24px;">No container lines on this order.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="foot">
            Generated {{ now()->format('Y-m-d H:i') }} · Tracer · Every container traces to its vendor, origin and harvest date.
        </div>
    </div>
</body>
</html>
