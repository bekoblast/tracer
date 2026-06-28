<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forward trace — {{ $subject['code'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: ui-sans-serif, system-ui, Arial, sans-serif; color: #1f2937; margin: 0; padding: 32px; background: #f3f4f6; }
        .sheet { max-width: 1040px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        .brand { font-size: 13px; letter-spacing: .15em; text-transform: uppercase; color: #b45309; font-weight: 700; }
        h1 { font-size: 22px; margin: 4px 0 2px; }
        .sub { color: #6b7280; margin-bottom: 24px; }
        .meta { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px 24px; margin-bottom: 20px;
                padding: 16px; background: #fafaf9; border: 1px solid #e7e5e4; border-radius: 6px; }
        .meta div span { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #9ca3af; }
        .meta div strong { font-size: 15px; }
        .summary { display: flex; gap: 28px; margin: 0 0 24px; flex-wrap: wrap; }
        .summary .box { background: #1c1917; color: #fff; border-radius: 6px; padding: 12px 18px; }
        .summary .box span { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #d6d3d1; }
        .summary .box strong { font-size: 20px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { text-align: left; padding: 9px 10px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        thead th { background: #1c1917; color: #fff; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
        tbody tr:nth-child(even) { background: #fafafa; }
        .pill { display: inline-block; padding: 1px 8px; border-radius: 999px; background: #dbeafe; color: #1e40af; font-size: 11px; }
        .pill.proc { background: #fef3c7; color: #92400e; }
        a.cert { color: #b45309; text-decoration: none; }
        a.cert:hover { text-decoration: underline; }
        .actions { max-width: 1040px; margin: 0 auto 16px; text-align: right; }
        .btn { background: #b45309; color: #fff; border: 0; padding: 9px 18px; border-radius: 6px; cursor: pointer; font-size: 14px; }
        .foot { margin-top: 24px; font-size: 11px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 12px; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; max-width: none; padding: 0; }
            .actions { display: none; }
            a.cert { color: #1f2937; }
        }
    </style>
</head>
<body>
    @php
        $totalExported = $destinations->sum(fn ($d) => (float) $d['quantity']);
        $customers = $destinations->pluck('customer')->filter()->unique()->values();
    @endphp

    <div class="actions">
        <button class="btn" onclick="window.print()">Print / Save PDF</button>
    </div>

    <div class="sheet">
        <div class="brand">{{ config('company.name') }}</div>
        <h1>Forward Trace · Where did it go?</h1>
        <div class="sub">{{ $subject['kind'] }} <strong>{{ $subject['code'] }}</strong> — every customer that received material from this {{ strtolower($subject['kind']) }}.</div>

        <div class="meta">
            <div><span>Product</span><strong>{{ $subject['product'] ?? '—' }}</strong></div>
            @if ($subject['source_batch'])
                <div><span>Source raw batch</span><strong>{{ $subject['source_batch'] }}</strong></div>
            @endif
            <div><span>Vendor</span><strong>{{ $subject['vendor'] ?? '—' }}</strong></div>
            <div><span>Origin</span><strong>{{ $subject['origin'] ?? '—' }}</strong></div>
            <div><span>Truck</span><strong>{{ $subject['truck'] ?? '—' }}</strong></div>
            <div><span>Harvested</span><strong>{{ $subject['harvest'] ? \Illuminate\Support\Carbon::parse($subject['harvest'])->format('Y-m-d') : '—' }}</strong></div>
            <div><span>Intake qty</span><strong>{{ number_format((float) $subject['quantity'], 2) }} kg</strong></div>
            <div><span>Still in stock</span><strong>{{ number_format((float) $subject['remaining'], 2) }} kg</strong></div>
        </div>

        <div class="summary">
            <div class="box"><span>Containers shipped</span><strong>{{ $destinations->count() }}</strong></div>
            <div class="box"><span>Total exported</span><strong>{{ number_format($totalExported, 0) }} kg</strong></div>
            <div class="box"><span>Customers reached</span><strong>{{ $customers->count() }}</strong></div>
        </div>

        @if ($customers->isNotEmpty())
            <p style="margin:0 0 18px;color:#6b7280;font-size:13px;">
                Customers: <strong>{{ $customers->join(', ') }}</strong>
            </p>
        @endif

        <table>
            <thead>
                <tr>
                    <th>Path</th>
                    <th>Customer</th>
                    <th>Destination</th>
                    <th>PO #</th>
                    <th>Container</th>
                    <th>Seal</th>
                    <th>Qty (kg)</th>
                    <th>Shipped</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($destinations as $d)
                    <tr>
                        <td><span class="pill {{ \Illuminate\Support\Str::startsWith($d['path'], 'Via') ? 'proc' : '' }}">{{ $d['path'] }}</span></td>
                        <td><strong>{{ $d['customer'] ?? '—' }}</strong></td>
                        <td>{{ $d['location'] ?? '—' }}</td>
                        <td>{{ $d['po'] ?? '—' }}</td>
                        <td>{{ $d['container'] ?? '—' }}</td>
                        <td>{{ $d['seal'] ?? '—' }}</td>
                        <td>{{ number_format((float) $d['quantity'], 2) }}</td>
                        <td>
                            {{ $d['shipped'] ? \Illuminate\Support\Carbon::parse($d['shipped'])->format('Y-m-d') : '—' }}
                            · <a class="cert" href="{{ route('exports.trace', $d['export_id']) }}">certificate ↗</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:#9ca3af;padding:24px;">This {{ strtolower($subject['kind']) }} has not been exported yet — all of it is still in stock.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="foot">
            Generated {{ now()->format('Y-m-d H:i') }} · Tracer · Forward trace for recall &amp; distribution lookup.
        </div>
    </div>
</body>
</html>
