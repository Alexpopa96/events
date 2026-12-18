<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 36px 42px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #0B1020; }
    h1 { font-size: 20px; margin: 0 0 4px 0; }
    h2 { font-size: 13px; margin: 20px 0 8px 0; color: #5A18D6; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; vertical-align: top; padding: 5px 6px; border-bottom: 1px solid #EBEAF2; }
    th { font-size: 9.5px; color: #8A8FA8; font-weight: normal; }
    tr { page-break-inside: avoid; }
    .muted { color: #8A8FA8; }
</style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p class="muted">
        {{ $guests->sum('party_size') }} invitați · {{ $guests->sum('attending') }} confirmați
    </p>

    <h2>Meniuri</h2>
    <table>
        @foreach ($menus as $menu)
            <tr><td>{{ $menu['name'] }}</td><td>{{ $menu['count'] }}</td></tr>
        @endforeach
    </table>

    @foreach ($tables as $table)
        @php $seated = $guests->where('event_table_id', $table->id); @endphp
        <h2>{{ $table->name }} <span class="muted">({{ $seated->sum(fn ($guest) => $guest->seats()) }} din {{ $table->seats }})</span></h2>
        <table>
            @forelse ($seated as $guest)
                <tr><td style="width: 70%">{{ $guest->name }}</td><td>{{ $guest->seats() }} {{ $guest->seats() === 1 ? 'loc' : 'locuri' }}</td></tr>
            @empty
                <tr><td class="muted">Nimeni încă</td></tr>
            @endforelse
        </table>
    @endforeach

    <h2>Toți invitații</h2>
    <table>
        <tr><th>Nume</th><th>Răspuns</th><th>Locuri</th><th>Meniu</th><th>Observații</th></tr>
        @foreach ($guests as $guest)
            <tr>
                <td>{{ $guest->name }}</td>
                <td>{{ $statuses[$guest->status] }}</td>
                <td>{{ $guest->attending ?? $guest->party_size }}</td>
                <td>{{ $guest->status === 'no' ? '' : $describe($guest) }}</td>
                <td>{{ $guest->note }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
