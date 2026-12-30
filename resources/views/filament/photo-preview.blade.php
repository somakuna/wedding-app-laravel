@if ($photo)
    <div style="display:flex;gap:1.5rem;flex-wrap:wrap" x-data>
        @foreach (['Mobitel' => 'width:195px;height:192px', 'Veliki zaslon' => 'width:122px;height:216px'] as $label => $size)
            <figure style="margin:0">
                <img src="{{ $photo['src'] }}" alt="Pregled fotografije: {{ $label }}"
                     style="{{ $size }};object-fit:cover;border-radius:4px;object-position:{{ $photo['focus'] }}"
                     x-bind:style="{ objectPosition: `${Number($wire.data.photo_focus_x ?? 50)}% ${Number($wire.data.photo_focus_y ?? 50)}%` }">
                <figcaption style="font-size:.875rem;margin-top:.375rem">{{ $label }}</figcaption>
            </figure>
        @endforeach
    </div>
@else
    <p style="font-size:.875rem">Fotografija još nije učitana. Na naslovnici je prikazana ilustracija.</p>
@endif
