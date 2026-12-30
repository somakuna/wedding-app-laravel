@php
    use App\Support\Settings;

    $photo = $settings->photo();
    $names = $settings->names();
    $date = Settings::formatDate($settings->weddingDate());
    $photoRight = $settings->get('photo_side') === 'right';
    $contacts = $settings->get('contacts');
@endphp
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $names }} – {{ $date }}</title>
    <meta name="description" content="Pozivnica za vjenčanje, {{ $date }}">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="theme-color" content="{{ $palette->colors()['primary'] }}">
    <meta name="format-detection" content="telephone=no">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="hr_HR">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:title" content="{{ $names }} – {{ $date }}">
    <meta property="og:description" content="Pozivnica za vjenčanje">
    @if ($settings->ogImageUrl())
        <meta property="og:image" content="{{ $settings->ogImageUrl() }}">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $names }}, {{ $date }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/great-vibes-latin-400-normal.woff2') }}" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/alegreya-sans-latin-400-normal.woff2') }}" crossorigin>
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $palette->css() !!}</style>
</head>
<body x-data="rsvpForm(@js(['url' => route('rsvp.store', absolute: false), 'tokenUrl' => route('rsvp.token', absolute: false), 'csrf' => csrf_token(), 'maxGuests' => config('wedding.max_guests_per_rsvp')]))">
    <main>
        {{-- Naslovni dio --}}
        <header class="split:flex {{ $photoRight ? 'split:flex-row-reverse' : '' }}">
            <div class="hero-photo relative shrink-0 overflow-hidden bg-bordo">
                @if ($photo)
                    <picture>
                        @foreach ($photo['sources'] as $format => $srcset)
                            <source type="image/{{ $format }}" srcset="{{ $srcset }}" sizes="(min-width: 64rem) 57vh, (orientation: landscape) and (min-width: 36rem) 57vh, 100vw">
                        @endforeach
                        <img src="{{ $photo['src'] }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" alt="{{ $names }}"
                             fetchpriority="high" decoding="async" class="size-full object-cover" style="object-position: {{ $photo['focus'] }}">
                    </picture>
                @else
                    <x-flowers on-dark class="absolute inset-x-0 bottom-0 mx-auto h-[88%]" />
                @endif
            </div>

            <div class="relative flex flex-1 flex-col p-3 split:min-h-svh split:p-7">
                <div class="card-frame relative flex flex-1 flex-col items-center justify-center overflow-hidden px-6 pt-10 pb-36 text-center split:px-10 split:py-16">
                    <h1 class="font-script text-[clamp(3.1rem,15.5vw,5rem)] leading-[1.15] text-bordo split:text-[clamp(3rem,7.4vw,8.5rem)]">{{ $names }}</h1>
                    <p class="mt-2 text-3xl split:mt-4 split:text-4xl">{{ $date }}</p>
                    @if ($open)
                        <button type="button" class="btn-bordo mt-7 split:mt-12" x-on:click="open()">{{ $settings->get('hero_button') }}</button>
                    @endif
                    <x-flowers class="pointer-events-none absolute -bottom-8 h-44 split:-bottom-10 split:h-[34svh] {{ $photoRight ? 'left-1 -scale-x-100' : 'right-1' }}" />
                </div>
            </div>
        </header>

        {{-- Raspored dana --}}
        <section aria-labelledby="raspored" class="px-6 py-20 sm:py-32">
            <h2 id="raspored" class="reveal text-center">Raspored dana</h2>
            <ol class="mx-auto mt-14 max-w-5xl [--dot:1.05rem] sm:mt-20 sm:[--dot:1.65rem]">
                @foreach ($settings->get('schedule') as $event)
                    <li class="reveal group grid grid-cols-[5.5rem_1fr] sm:grid-cols-2" style="--delay: {{ $loop->index * 120 }}ms">
                        <time class="pt-0.5 pr-5 text-right text-3xl leading-none font-light text-bordo sm:pr-10 sm:text-5xl">{{ $event['time'] }}</time>
                        <div class="relative pb-14 pl-6 group-last:pb-0 sm:pl-10">
                            {{-- Linija ide od sredine ovog do sredine sljedećeg romba. --}}
                            <span class="absolute top-(--dot) left-0 h-full w-px bg-zelena group-last:hidden" aria-hidden="true"></span>
                            <span class="absolute top-[calc(var(--dot)-5.5px)] -left-[5px] z-1 size-[11px] rotate-45 bg-bordo" aria-hidden="true"></span>
                            <h3 class="text-2xl leading-tight font-medium sm:pt-1.5 sm:text-3xl">{{ $event['title'] }}</h3>
                            <p class="mt-2 text-pretty">{{ preg_replace('/ (?=\d)/u', "\u{00A0}", $event['location']) }}</p>
                            <a href="{{ Settings::mapUrl($event) }}" target="_blank" rel="noopener noreferrer" class="link -my-1 inline-block py-2"
                               aria-label="Otvori kartu: {{ $event['title'] }}, {{ $event['location'] }}">Otvori kartu</a>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Potvrda dolaska --}}
        <section aria-labelledby="potvrda" class="on-dark relative overflow-hidden bg-bordo px-6 py-20 text-center text-krem sm:py-32">
            <x-flowers on-dark class="pointer-events-none absolute -bottom-10 -left-8 hidden h-[88%] opacity-90 md:block" />
            <x-flowers on-dark class="pointer-events-none absolute -right-8 -bottom-10 hidden h-[88%] -scale-x-100 opacity-90 lg:block" />
            <div class="reveal relative mx-auto max-w-xl">
                <h2 id="potvrda" class="text-krem">Potvrda dolaska</h2>
                @if ($open)
                    <p class="mt-6 text-2xl text-balance">{{ $settings->rsvpText() }}</p>
                    <button type="button" class="btn-krem mt-9" x-on:click="open()">{{ $settings->get('hero_button') }}</button>
                    <noscript><p class="mt-6">Za obrazac je potreban JavaScript. Dolazak možete potvrditi i telefonom.</p></noscript>
                @else
                    <p class="mt-6 text-2xl text-balance">{{ $settings->get('closed_text') }}</p>
                    <ul class="mt-8 flex flex-wrap justify-center gap-4">
                        @foreach ($contacts as $contact)
                            <li><a class="btn-krem" href="{{ Settings::telUrl($contact['phone']) }}">{{ $contact['name'] }}: {{ $contact['phone'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        {{-- Kontakti --}}
        <section aria-labelledby="kontakti" class="px-6 pt-20 pb-16 text-center sm:pt-28 sm:pb-24">
            <h2 id="kontakti" class="reveal">Kontakti</h2>
            <ul class="reveal mx-auto mt-10 flex max-w-2xl flex-col items-center justify-center gap-8 sm:flex-row sm:gap-20">
                @foreach ($contacts as $contact)
                    <li>
                        <a href="{{ Settings::telUrl($contact['phone']) }}" class="group block px-4 py-2">
                            <span class="block text-xl">{{ $contact['name'] }}</span>
                            <span class="block text-3xl text-bordo underline decoration-bordo/30 decoration-1 underline-offset-8 group-hover:decoration-bordo">{{ $contact['phone'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <x-flowers shape="sprig" class="reveal mx-auto mt-16 w-72 sm:mt-24 sm:w-96" />
        </section>
    </main>

    <footer class="px-3 pb-3 split:px-7 split:pb-7">
        <div class="relative overflow-hidden bg-bordo-dark px-6 pt-20 pb-52 text-center text-krem sm:py-32">
            <p class="reveal relative mx-auto max-w-lg text-3xl leading-snug font-light text-balance sm:text-4xl">{{ $settings->get('closing_text') }}</p>
            <x-flowers on-dark class="pointer-events-none absolute -bottom-8 left-1/2 h-52 -translate-x-1/2 sm:left-4 sm:h-[85%] sm:translate-x-0" />
        </div>
    </footer>

    @if ($open)
        @include('partials.rsvp-dialog')
    @endif
</body>
</html>
