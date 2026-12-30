# Web pozivnica za vjenčanje s RSVP-om i rasporedom sjedenja

Ti si senior full-stack developer i UI dizajner. Izradi kompletnu, produkcijski
spremnu aplikaciju: javnu pozivnicu i zaštićenu administraciju. Cijelo sučelje je
na hrvatskom jeziku. Koristi točne tekstove iz specifikacije i ne izmišljaj podatke.

## 1. Tehnologija
- Laravel (aktualna stabilna verzija), PHP 8.3+, MySQL 8 / MariaDB
- Javni dio: Blade, Tailwind CSS, Alpine.js
- Administracija: Filament; plan stolova kao zasebna prilagođena stranica
- Drag and drop: interact.js ili drugo rješenje na Pointer Events API-ju.
  Ne koristi izvorni HTML5 drag and drop jer je nepouzdan na dodirnim zaslonima.
- Baza: utf8mb4, kolacija utf8mb4_croatian_ci (ispravan redoslijed č, ć, đ, š, ž)
- Vremenska zona: Europe/Zagreb

## 2. Dizajn
Priložene su dvije slike:
1. Fotografija para: koristi se u naslovnom dijelu.
2. Tiskana pozivnica: samo inspiracija za boje i detalje, ne kopiraj je.

Smjer: elegantno, romantično, puno praznog prostora, dojam kvalitetne tiskane
pozivnice.
- Dominiraju bordo i krem, uz malo prigušene zelene.
- Početna paleta (uskladi s priloženim slikama): bordo #6B1F2E,
  tamni bordo #45121D, krem #FAF5EC, tamniji krem #EFE5D5,
  prigušena zelena #7C8769, tekst #3A2A2A.
- Bordo kale kao diskretan motiv: u kutu naslovnog dijela, kao razdjelnik
  sekcija i pri dnu. Izradi ih kao originalne SVG ilustracije. Ne smiju ometati
  čitljivost.
- Rukopisni font samo za imena (npr. Great Vibes), jednostavan font za ostalo.
  Fontovi moraju podržavati č, ć, đ, š, ž i biti posluženi lokalno.
- Blage animacije pri skrolanju, uz poštivanje prefers-reduced-motion.

## 3. Javna stranica (jedna stranica, mobile-first)

### Naslovni dio
- Desktop: dva stupca, fotografija omjera 9:16 s jedne strane, tekst s druge.
  Strana (lijevo/desno) bira se u postavkama.
- Mobitel: fotografija iznad teksta; lica ne smiju biti odrezana, a imena i
  datum moraju se vidjeti uz minimalno skrolanje.
- Tekst: "Lara & Antonio", "15. 5. 2027."
- Gumb: "Potvrdi dolazak"

### Raspored dana (vremenska crta)
- 15:30 - Okupljanje
  Atrij Likovne galerije, Nemčićev trg 6, Križevci
- 17:00 - Obred vjenčanja
  Atrij Likovne galerije, Nemčićev trg 6, Križevci
- 19:30 - Proslava i večera
  Hotel Kalnik, Trg sv. Florijana 15, Križevci
Uz svaku lokaciju dodaj poveznicu "Otvori kartu".

### Potvrda dolaska
- Tekst: "Molimo potvrdite dolazak do 20. 4. 2027."
- Gumb otvara obrazac (modal na desktopu, puni zaslon na mobitelu).

### Kontakti (klik pokreće poziv)
- Lara - 091 970 1107
- Antonio - 098 197 1153

### Završetak
"Jedva čekamo da zajedno nazdravimo ljubavi!"

## 4. Obrazac za potvrdu dolaska
1. Dolazite li na vjenčanje? (Da / Ne), obavezno
2. Ime i prezime osobe koja ispunjava, obavezno
3. Ako DA:
   - Osoba koja ispunjava automatski je prvi gost, uz mogućnost uklanjanja.
   - Gumb "+ Dodaj osobu"; za svaku osobu zasebna polja Ime i Prezime.
   - Trebate li sobu u Hotelu Kalnik? (Da / Ne); ako da: za koliko osoba.
4. Ako NE: sakrij ostala polja i prikaži ljubaznu poruku.

Pravila:
- Validacija na klijentu i poslužitelju, poruke na hrvatskom.
- Broj osoba za sobu ne može biti veći od broja prijavljenih gostiju.
- Prije slanja prikaži sažetak, nakon slanja jasnu potvrdu.
- Spriječi dvostruko slanje. Moguće duplikate označi u administraciji,
  nemoj ih automatski brisati.
- Nakon 20. 4. 2027. u 23:59 obrazac se zatvara i prikazuje kontakte.
- CSRF zaštita, honeypot i ograničenje broja zahtjeva.
- Ispod obrasca kratka obavijest o privatnosti.

## 5. Baza podataka (MySQL)
- users: administratori
- rsvps: kontakt ime i prezime, dolazi (da/ne), treba sobu, broj osoba za sobu,
  napomena administratora, vrijeme slanja
- guests: rsvp_id (nullable), ime, prezime, wedding_table_id (nullable)
- wedding_tables: broj (jedinstven), naziv, oblik, kapacitet,
  pozicija x i y, rotacija
- settings: ključ i vrijednost

Svaka osoba je zaseban zapis u guests. Poziciju stola spremaj relativno
u odnosu na dvoranu, a ne u pikselima zaslona. Brisanje stola ne briše goste,
nego ih vraća među neraspoređene.

## 6. Administracija

### Prijava
- Siguran login, bez javne registracije. Prvi administrator stvara se
  artisan naredbom. Podrži više administratora.

### Nadzorna ploča
- Broj odgovora, gosti koji dolaze, odbijenice, potrebne sobe i osobe,
  raspoređeni i neraspoređeni gosti, slobodna mjesta.

### Postavke
- Broj stolova i zadani kapacitet stola.
  - Povećanjem broja automatski nastaju novi numerirani stolovi.
  - Kod smanjenja prvo ukloni prazne stolove. Ako bi se uklonio stol s gostima,
    prikaži upozorenje i traži potvrdu.
- Fotografija, njezina strana, tekstovi, raspored dana, kontakti i rok prijave.

### Gosti i odgovori
- Pregled, pretraga, filtri, ručno dodavanje, uređivanje i brisanje.

### Vizualni plan stolova (ključna funkcionalnost)
- Prikaz dvorane sa stolovima na kojima piše broj i popunjenost, npr. "6/8".
- Stolovi se premještaju mišem i prstom. Pozicija se automatski sprema.
- Bočni popis neraspoređenih gostiju s pretragom.
- Gost se povlači s popisa na stol, s jednog stola na drugi i natrag na popis.
- Alternativa bez povlačenja: dodir na gosta, zatim odabir stola iz izbornika.
- Klik na stol prikazuje goste i omogućuje uređivanje broja, naziva,
  oblika (okrugli/pravokutni) i kapaciteta.
- Pun stol je vizualno označen; prekoračenje traži potvrdu.
- Zumiranje, pomicanje prikaza, poravnanje na mrežu i poništavanje zadnje radnje.
- Mobitel: popis gostiju je izvlačiva ploča pri dnu. Povlačenje stola ne smije
  pomicati stranicu.
- Ako spremanje ne uspije, vrati prethodno stanje i prikaži poruku.

### Popis gostiju
- Pogled A: abecedno po prezimenu, s brojem stola.
- Pogled B: grupirano po stolovima, gosti unutar stola abecedno.
- Ispis (A4) i izvoz u PDF i Excel za oba pogleda.

## 7. Kvaliteta
- Ispravno radi od 360 px širine, u aktualnim verzijama Safarija, Chromea
  i Firefoxa.
- Dobar kontrast, upotrebljivo tipkovnicom, označena polja obrasca.
- Optimizirane slike (WebP/AVIF), Lighthouse mobile iznad 90.
- noindex jer stranica sadrži privatne podatke; Open Graph slika i naslov
  za dijeljenje putem WhatsAppa i Vibera.
- Automatski testovi za: slanje obrasca, rok prijave, dodjelu gosta stolu,
  kapacitet, promjenu broja stolova i zaštitu administracije.

## 8. Način rada
1. Ukratko iznesi plan i shemu baze. Pitaj samo ako te nešto stvarno blokira.
2. Radi redom: baza, javna stranica, obrazac, administracija, plan stolova,
   popisi i izvoz.
3. Nakon svake cjeline pokreni testove i provjeri mobilni i desktop prikaz.
4. Isporuči cijeli kod, migracije, demo podatke (odvojene od produkcije),
   .env.example i README s uputama za instalaciju na VPS, uključujući
   SSL i backup baze.

Ne ostavljaj TODO komentare, lažne gumbe ni nedovršene funkcije.