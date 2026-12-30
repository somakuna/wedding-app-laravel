{{-- Samostalna stranica: ne čita bazu ni postavke, pa radi i kad je aplikacija u kvaru ili održavanju. --}}
@props(['title', 'home' => true])
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $title }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        body { box-sizing: border-box; min-height: 100vh; margin: 0; padding: 16px; display: grid; background: #faf5ec; color: #3a2a2a; font: 1.125rem/1.6 'Segoe UI', system-ui, sans-serif; }
        main { display: grid; place-content: center; justify-items: center; padding: 48px 24px; border: 6px solid #7c8769; outline: 1px solid #7c8769; outline-offset: -14px; text-align: center; }
        h1 { max-width: 20ch; margin: 0; color: #6b1f2e; font-size: 2.125rem; font-weight: 400; line-height: 1.25; }
        p { max-width: 34ch; margin: 16px 0 0; }
        a { margin-top: 28px; padding: 12px 28px; background: #6b1f2e; color: #faf5ec; text-decoration: none; }
        a:focus-visible { outline: 3px solid #566043; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $title }}</h1>
        <p>{{ $slot }}</p>
        @if ($home)
            <a href="/">Otvori pozivnicu</a>
        @endif
    </main>
</body>
</html>
