# Napredak i arhitektura

Sažetak za brzi nastavak rada. Specifikacija je u `CLAUDE.md`, instalacija u `README.md`.

## Odluke
- PDF izvoz ne radimo (odluka korisnika, 29. 12. 2026.); ostaju ispis (A4) i Excel.
- Ime i prezime kontakta dva su polja, da prvi gost ne ovisi o pogađanju prezimena.
- „Ne dolazi” ne briše goste: skriveni su kroz `Guest::attending()` i gube mjesto za stolom.
- Brisanje odgovora briše njegove goste; brisanje stola goste vraća među neraspoređene.
- Zadani tekstovi su u `config/wedding.php`; vrijednosti iz tablice `settings` imaju prednost.
- Osobni podaci (imena, datumi, lokacije, telefoni) ne smiju biti u kodu, samo u bazi (odluka korisnika, 30. 12. 2026.). Bez njih `Settings::isConfigured()` vraća false i `/` prikazuje `preparing.blade.php`. Testovi i `DemoSeeder` koriste izmišljene.
- Duplikati se računaju pri prikazu (`DuplicateDetector`), ništa se ne briše. „Nije duplikat” označava cijelu skupinu.

## Gdje je što
| Dio | Datoteke |
|---|---|
| Javna stranica | `resources/views/invitation.blade.php`, `partials/rsvp-dialog.blade.php`, `components/flowers.blade.php`, `resources/css/app.css` |
| Obrazac | `resources/js/rsvp.js`, `StoreRsvpRequest`, `RsvpSubmission`, `EnsureRsvpIsOpen`, limiter u `AppServiceProvider` |
| Postavke | `app/Support/Settings.php`, `app/Filament/Pages/ManageSettings.php` |
| Boje | `config/wedding.php` (`palettes`), `app/Support/Palette.php` (izvedene nijanse, kontrast, CSS varijable u `<head>`) |
| Cvijeće | `config/wedding.php` (`flowers`), `app/Support/Flowers.php`, `public/cvijece/*.svg`, generator `tools/flowers/` |
| Pregled boja i cvijeća | `resources/views/filament/appearance-preview.blade.php` |
| Fotografija i OG slika | `app/Services/PhotoProcessor.php` |
| Stolovi | `app/Services/SeatingService.php` (dodjela, kapacitet, broj stolova), `Admin/SeatingController` (JSON API) |
| Plan stolova | `resources/views/filament/seating-plan.blade.php`, `resources/js/seating.js`, `resources/css/seating.css` |
| Popisi | `app/Services/GuestList.php`, `GuestListPage`, `Admin/GuestListController`, `views/admin/guest-list-print.blade.php` |
| Stranice s greškom | `resources/views/errors/*`, `components/error-page.blade.php` (bez baze i postavki) |
| cPanel (odabrani hosting) | `README.md`: korisnik povlači kod iz gita; `vendor` i `public/build` nisu u gitu |
| Produkcija na VPS-u | `README.md` (VPS), `deploy/update.sh` (nadogradnja iz gita), `deploy/backup.sh`, `deploy/nginx.conf` |
| Panel i zaštićene rute | `app/Providers/Filament/AdminPanelProvider.php` |

## Zamke
- SVG-ove u `public/cvijece` ne uređivati ručno: `node tools/flowers/build.mjs [kale ruze …]` (bez dodatnih paketa; do minute za sve).
- CSS varijable zovu se `--color-bordo`, `--color-krem`, `--color-zelena` i kad je odabrana druga paleta.
- Administracija, ispis i favicon namjerno ostaju bordo.
- Lokalnu bazu (naziv je u `.env`) korisnik uređuje (npr. vlastiti događaji): ne raditi `migrate:fresh` bez pitanja; za probe koristiti kopiju baze i zaseban `LARAVEL_STORAGE_PATH`, uz `php -d variables_order=EGPCS -S …` (bez toga se varijabla zanemari pa proba prepiše predmemoriju i OG sliku).
- U `seating.js` metoda se ne smije zvati kao varijabla petlje u Bladeu (`table`, `guest`, `seat`): Alpine je zakloni.
- `exclude_unless` uspoređuje stroge booleane, zato `StoreRsvpRequest` prvo pretvara vrijednosti.
- OpenSpout tekst s „=” pretvara u formulu; koristiti `StringCell`.
- Nakon izmjena JS-a, CSS-a ili Tailwind klasa pokrenuti `npm run build`.
- Testovi koriste MySQL bazu `pozivnica_test` i zaseban direktorij pogleda.

## Stanje
Sve cjeline iz specifikacije su izrađene: baza, javna stranica, obrazac, administracija, plan stolova, popisi i Excel.

Dodano 30. 12. 2026.: palete i vlastite boje, izbor cvijeća (kale, ruže, božuri, ljiljani, jasmin), centrirana vremenska crta. 59 testova; Lighthouse mobile 96–97 s najtežim cvijećem.

Provjereno 29. 12. 2026.: 56 automatskih testova; obrazac i plan stolova u Chromiumu, Firefoxu i WebKitu; Lighthouse mobile 95–98 (performanse) i 100 (pristupačnost); backup i vraćanje baze.
Nije provjereno: instalacija na stvarnom VPS-u, fizički mobiteli, pregled poveznice u WhatsAppu i Viberu.
Lokalna baza sadrži demo podatke.

Pregled koda 30. 12. 2026.: ispravljeno gubljenje izmjene obrasca nakon prekida veze, uklanjanje stolova iz zastarjele stranice Postavke, skrivene vlastite boje koje blokiraju spremanje i broj osoba za sobu nakon brisanja gosta. OpenSpout 4.33.2 (sigurnosna zakrpa). Sada 62 PHP testa (`php artisan test`) i 2 JS testa (`npm test`).
Neiskorišteno: `PhotoProcessor::remove()`.

Priprema za produkciju 30. 12. 2026.: čista instalacija iz gita u produkcijskom načinu provjerena lokalno (Windows); stranice s greškom na hrvatskom. Skripte za Ubuntu provjerene samo sintaktički. Git: grana `main` na GitHubu, commitove radi korisnik.
