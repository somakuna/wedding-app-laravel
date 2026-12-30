{{-- Buket za kutove (bouquet) ili grančica za razdjelnik (sprig). Vrsta i boja biraju se u Postavkama. --}}
@props(['shape' => 'bouquet', 'onDark' => false])
@php([, $width, $height] = App\Support\Flowers::SHAPES[$shape])
<img src="{{ app(App\Support\Flowers::class)->url($shape, $onDark) }}" width="{{ $width }}" height="{{ $height }}" alt="" loading="lazy" decoding="async"
     {{ $attributes->class(['max-w-none select-none', 'w-auto' => $shape === 'bouquet', 'h-auto' => $shape === 'sprig']) }}>
