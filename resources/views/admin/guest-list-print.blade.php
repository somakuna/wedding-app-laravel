<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Popis gostiju – {{ $settings->names() }}</title>
    <style>
        @page { size: A4; margin: 16mm 14mm; }
        body { font: 11pt/1.35 'Segoe UI', Arial, sans-serif; color: #222; margin: 0 auto; max-width: 182mm; }
        header { display: flex; justify-content: space-between; align-items: baseline; border-bottom: 2px solid #6b1f2e; margin-bottom: 6mm; padding-bottom: 2mm; }
        h1 { font-size: 17pt; font-weight: 600; color: #6b1f2e; margin: 0; }
        header p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th { text-align: left; border-bottom: 1px solid #222; padding: 1.2mm 2mm; }
        td { border-bottom: 1px solid #ddd; padding: 1.2mm 2mm; }
        tr { break-inside: avoid; }
        .n { width: 10mm; color: #666; }
        .groups { columns: 2; column-gap: 12mm; }
        .group { break-inside: avoid; margin-bottom: 7mm; }
        .group h2 { font-size: 12.5pt; margin: 0 0 1mm; border-bottom: 1px solid #222; padding-bottom: 1mm; display: flex; justify-content: space-between; }
        .group ol { margin: 0; padding-left: 7mm; }
        .group li { padding: .7mm 0; }
        .toolbar { padding: 12px 0; text-align: right; }
        .toolbar button { font: inherit; padding: 8px 18px; background: #6b1f2e; color: #fff; border: 0; border-radius: 3px; cursor: pointer; }
        @media screen { body { padding: 0 12px 40px; } }
        @media screen and (max-width: 600px) { .groups { columns: 1; } }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Ispiši</button></div>
    <header>
        <h1>{{ $guests ? 'Popis gostiju' : 'Popis gostiju po stolovima' }}</h1>
        <p>{{ $settings->names() }}, {{ \App\Support\Settings::formatDate($settings->weddingDate()) }}</p>
    </header>
    @if ($guests)
        <table>
            <thead><tr><th class="n">#</th><th>Prezime i ime</th><th>Stol</th></tr></thead>
            <tbody>
                @foreach ($guests as $guest)
                    <tr><td class="n">{{ $loop->iteration }}</td><td>{{ $guest->last_name }} {{ $guest->first_name }}</td><td>{{ $guest->weddingTable?->label() ?? 'Neraspoređen' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="groups">
            @foreach ($groups as $group)
                <section class="group">
                    <h2><span>{{ $group['title'] }}</span><span>{{ $group['guests']->count() }}{{ $group['capacity'] ? '/'.$group['capacity'] : '' }}</span></h2>
                    @if ($group['guests']->isEmpty())
                        <p>Nema gostiju</p>
                    @else
                        <ol>@foreach ($group['guests'] as $guest)<li>{{ $guest->last_name }} {{ $guest->first_name }}</li>@endforeach</ol>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
    <script>addEventListener('load', () => window.print());</script>
</body>
</html>
