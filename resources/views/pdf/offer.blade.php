<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 36px 42px 66px 42px; }
    body { margin: 0; font-family: "DejaVu Sans", sans-serif; font-size: 13px; line-height: 1.45; color: #0B1020; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; text-align: left; }
    .muted { color: #8A8FA8; }
    .strong { font-weight: bold; }
    .right { text-align: right !important; }
    .header { border-bottom: 2px solid #5A18D6; padding-bottom: 16px; }
    .brand { height: 34px; }
    .logo { width: 46px; height: 46px; border-radius: 12px; }
    .pill { display: inline-block; background: #EEE8FF; color: #5A18D6; font-size: 11px; font-weight: bold; padding: 3px 12px 5px 12px; border-radius: 12px; }
    h1 { margin: 10px 0 2px 0; font-size: 25px; line-height: 1.25; }
    h2 { margin: 24px 0 10px 0; font-size: 15px; }
    .facts { border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px; width: auto; }
    .tile { background: #F6F5FB; border-radius: 12px; padding: 10px 12px 12px 12px; }
    .tile .label { font-size: 10px; color: #8A8FA8; }
    .tile .value { font-size: 13px; font-weight: bold; margin-top: 2px; }
    .old { text-decoration: line-through; color: #9A9DB0; font-weight: normal; font-size: 11px; }
    .new { color: #5A18D6; }
    .lines th { font-size: 11px; font-weight: normal; color: #8A8FA8; padding: 0 10px 8px 10px; }
    .lines td { border-top: 1px solid #EBEAF2; padding: 11px 10px; }
    .total { background: #5A18D6; color: #ffffff; border-radius: 14px; padding: 16px 20px; margin-top: 8px; }
    .total td { vertical-align: middle; }
    .total .sum { font-size: 27px; font-weight: bold; text-align: right; }
    .soft { color: #D9CCF7; font-size: 11px; }
    .chip { display: inline-block; border: 1px solid #E2E0EE; border-radius: 13px; padding: 4px 12px 6px 12px; margin: 0 6px 8px 0; font-size: 12px; }
    .message { background: #F6F5FB; border-radius: 12px; padding: 14px 16px; }
    footer { position: fixed; bottom: -40px; left: 0; right: 0; font-size: 9.5px; color: #9A9DB0; border-top: 1px solid #EBEAF2; padding-top: 8px; }
</style>
</head>
<body>
    <footer>Generat prin EventsHub. Platforma nu intermediază rezervarea sau plata; detaliile se stabilesc direct cu furnizorul.</footer>

    <div class="header">
        <table>
            <tr>
                <td style="vertical-align: middle;">@if($brand)<img class="brand" src="{{ $brand }}" alt="EventsHub">@else<span class="strong">EventsHub</span>@endif</td>
                <td class="right muted" style="vertical-align: middle; font-size: 11px;">
                    Cererea #{{ $request->id }}@if($number) · versiunea {{ $number }}@endif<br>
                    {{ ($number ? $terms->created_at : $offer->updated_at)->format('d.m.Y') }}
                </td>
            </tr>
        </table>
    </div>

    <table style="margin-top: 22px;">
        <tr>
            <td style="width: 58%;">
                <span class="pill">Propunere</span>
                <h1>{{ $request->title ?: $request->category->name }}</h1>
                <div class="muted">Pentru <span class="strong" style="color: #0B1020;">{{ $request->name }}</span></div>
            </td>
            <td class="right">
                @if($logo)<img class="logo" src="{{ $logo }}" alt=""><br>@endif
                <span class="strong">{{ $provider->company_name }}</span>
                @if($provider->user?->phone)<br><span class="muted">{{ $provider->user->phone }}</span>@endif
                @if($provider->user?->email)<br><span class="muted" style="font-size: 11px;">{{ $provider->user->email }}</span>@endif
            </td>
        </tr>
    </table>

    @php
        $changed = collect($changes)->keyBy('label');
        $facts = collect([
            'Data evenimentului' => $request->event_date?->format('d.m.Y'),
            'Locație' => $request->city,
            'Invitați' => $request->guest_count,
            'Buget estimat' => $request->budget_range,
        ])->filter(fn ($value, $label) => $value || $changed->has($label));
    @endphp

    @if ($facts->isNotEmpty())
        <h2>Evenimentul</h2>
        <table class="facts" style="width: 101%;">
            <tr>
                @foreach ($facts as $label => $value)
                    <td class="tile" style="width: {{ floor(100 / $facts->count()) }}%;">
                        <div class="label">{{ $label }}</div>
                        @if ($changed->has($label))
                            <div class="value new">{{ $changed[$label]['to'] }}</div>
                            @if ($value)<div class="old">{{ $value }}</div>@endif
                        @else
                            <div class="value">{{ $value }}</div>
                        @endif
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <h2>Preț</h2>
    @if ($terms->items)
        <table class="lines">
            <tr><th>Descriere</th><th class="right">Cant.</th><th class="right">Preț unitar</th><th class="right">Total</th></tr>
            @foreach ($terms->items as $item)
                <tr>
                    <td>{{ $item['name'] }}</td>
                    <td class="right">{{ $item['qty'] }}</td>
                    <td class="right">{{ number_format($item['unit_price'], 0, ',', '.') }} lei</td>
                    <td class="right strong">{{ number_format($item['qty'] * $item['unit_price'], 0, ',', '.') }} lei</td>
                </tr>
            @endforeach
        </table>
    @else
        <div style="margin-bottom: 4px;">{{ $offer->listing?->title ?? $request->category->name }}</div>
    @endif

    <div class="total">
        <table>
            <tr>
                <td><span class="strong" style="font-size: 15px;">Total</span><br><span class="soft">valabil până la {{ $terms->valid_until->format('d.m.Y') }}</span></td>
                <td class="sum">{{ number_format($terms->price, 0, ',', '.') }} lei</td>
            </tr>
        </table>
    </div>

    @php($deposit = \App\Support\Listings\Deposit::amount($terms->deposit_type, $terms->deposit_value, $terms->price))
    @if ($deposit !== null)
        <div style="margin-top: 10px;">
            @if ($deposit > 0)
                <span class="strong">Avans la rezervare: {{ number_format($deposit, 0, ',', '.') }} lei</span>
                <span class="muted">· rest de plată {{ number_format($terms->price - $deposit, 0, ',', '.') }} lei</span>
            @else
                <span class="strong">Fără avans la rezervare</span>
            @endif
        </div>
    @endif

    @if ($terms->includes)
        <h2>Include</h2>
        <div>@foreach ($terms->includes as $line)<span class="chip">{{ $line }}</span> @endforeach</div>
    @endif

    @if ($terms->message)
        <h2>Mesaj de la furnizor</h2>
        <div class="message">{!! nl2br(e($terms->message)) !!}</div>
    @endif
</body>
</html>
