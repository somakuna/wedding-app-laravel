<x-filament-panels::page>
    <style>
        .gl-table { width: 100%; border-collapse: collapse; font-size: .9375rem; }
        .gl-table th { text-align: left; font-weight: 600; border-bottom: 2px solid #7c8769; padding: .5rem .75rem; }
        .gl-table td { border-bottom: 1px solid #ececec; padding: .5rem .75rem; }
        .gl-table tr > :first-child { width: 3rem; color: #6b7280; font-variant-numeric: tabular-nums; }
        .gl-groups { display: grid; gap: 1.5rem 2.5rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 18rem), 1fr)); }
        .gl-groups h2 { font-weight: 600; border-bottom: 2px solid #7c8769; padding-bottom: .375rem; display: flex; justify-content: space-between; gap: 1rem; }
        .gl-groups li { padding: .3rem 0; border-bottom: 1px solid #ececec; }
        .gl-empty { color: #6b7280; }
    </style>

    <x-filament::tabs label="Pogled popisa">
        <x-filament::tabs.item :active="! $byTable" wire:click="$set('mode', 'abecedno')">Abecedno</x-filament::tabs.item>
        <x-filament::tabs.item :active="$byTable" wire:click="$set('mode', 'stolovi')">Po stolovima</x-filament::tabs.item>
    </x-filament::tabs>

    <x-filament::section>
        @if ($byTable)
            <div class="gl-groups">
                @forelse ($groups as $group)
                    <section>
                        <h2><span>{{ $group['title'] }}</span><span>{{ $group['guests']->count() }}{{ $group['capacity'] ? '/'.$group['capacity'] : '' }}</span></h2>
                        <ul>
                            @forelse ($group['guests'] as $guest)
                                <li>{{ $guest->last_name }} {{ $guest->first_name }}</li>
                            @empty
                                <li class="gl-empty">Nema gostiju</li>
                            @endforelse
                        </ul>
                    </section>
                @empty
                    <p class="gl-empty">Još nema stolova ni gostiju. Broj stolova određuje se u Postavkama.</p>
                @endforelse
            </div>
        @elseif ($guests->isEmpty())
            <p class="gl-empty">Još nema gostiju koji dolaze.</p>
        @else
            <table class="gl-table">
                <thead><tr><th scope="col">#</th><th scope="col">Prezime i ime</th><th scope="col">Stol</th></tr></thead>
                <tbody>
                    @foreach ($guests as $guest)
                        <tr><td>{{ $loop->iteration }}</td><td>{{ $guest->last_name }} {{ $guest->first_name }}</td><td>{{ $guest->weddingTable?->label() ?? 'Neraspoređen' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-panels::page>
