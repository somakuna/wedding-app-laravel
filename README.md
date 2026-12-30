# Pozivnica za vjenčanje

Javna pozivnica s potvrdom dolaska i zaštićena administracija: odgovori, gosti, vizualni plan stolova i popisi.

**Tehnologija:** Laravel 13, PHP 8.4+, MySQL 8 ili MariaDB 10.4+, Blade, Tailwind CSS 4, Alpine.js, Filament 5.

## Lokalno pokretanje

Potrebni su PHP 8.4.1+ (proširenja `pdo_mysql`, `gd` s WebP i FreeType podrškom, `intl`, `zip`, `mbstring`, `exif`), Composer, Node 22+ i baza.

```bash
mysql -u root -e "CREATE DATABASE pozivnica CHARACTER SET utf8mb4 COLLATE utf8mb4_croatian_ci"
composer install
npm install
cp .env.example .env      # za lokalni rad vidi vrijednosti ispod
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan wedding:photo PUTANJA/DO/FOTOGRAFIJE.jpg   # ili je kasnije učitajte u Postavkama
npm run build
php artisan admin:create
php artisan serve
```

U lokalnom `.env` postavite `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `SESSION_SECURE_COOKIE=false` i podatke za bazu.
Pozivnica je na `/`, a administracija na `/admin`.

### Demo podaci

Izmišljeni gosti, odgovori i stolovi. **Naredba briše cijelu bazu.** Seeder odbija rad kad je `APP_ENV=production`.

```bash
php artisan migrate:fresh --seeder=DemoSeeder
```

Demo prijava: `demo@example.com` / `demo-lozinka-1`.

### Testovi

Testovi trebaju pravu MySQL/MariaDB bazu jer provjeravaju hrvatsku abecedu:

```bash
mysql -u root -e "CREATE DATABASE pozivnica_test CHARACTER SET utf8mb4 COLLATE utf8mb4_croatian_ci"
php artisan test
```

## Naredbe

| Naredba | Namjena |
|---|---|
| `php artisan admin:create` | novi administrator; lozinka se unosi skriveno (`--generate` izrađuje nasumičnu) |
| `php artisan wedding:photo <putanja>` | postavlja naslovnu fotografiju i izrađuje sliku za WhatsApp i Viber |
| `php artisan db:seed --class=DemoSeeder` | demo podaci u praznu bazu |

## Instalacija na cPanel hosting

Potrebni su PHP 8.4.1+, Terminal, Git i Composer. Kod ide u početnu mapu, **pokraj** `public_html`, a ne u nju.

1. U cPanelu stvorite bazu i njezinog korisnika sa svim pravima, a za domenu odaberite PHP 8.4.
2. U **Domains** za *Document Root* upišite `pozivnica/public`, pokrenite *AutoSSL* i uključite *Force HTTPS Redirect*.
3. U Terminalu:

```bash
cd ~ && git clone git@github.com:KORISNIK/REPOZITORIJ.git pozivnica
cd pozivnica
composer install --no-dev --optimize-autoloader
npm ci && npm run build        # ako hosting nema Node, vidi ispod
cp .env.example .env && chmod 600 .env
php artisan key:generate
nano .env                      # APP_URL, DB_HOST=localhost, DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan migrate --force
php artisan storage:link
php artisan wedding:photo PUTANJA/DO/FOTOGRAFIJE.jpg   # ili je kasnije učitajte u Postavkama
php artisan admin:create
php artisan optimize
```

4. Prijavite se na `/admin` i u **Postavkama** upišite imena, datume, raspored dana i kontakte. Ti podaci namjerno nisu u kodu; dok ih ne spremite, na stranici piše „Pozivnica je u pripremi”.

**Bez Nodea:** mapa `public/build` nije u gitu. Na svom računalu pokrenite `npm run build` i prenesite je u `pozivnica/public/build`.

**PHP verzija:** ako `php -v` u Terminalu pokaže stariju verziju, umjesto `php` upišite npr. `/usr/local/bin/ea-php84`, a Composer pokrenite s `/usr/local/bin/ea-php84 $(which composer) install …`.

**Nova verzija:**

```bash
cd ~/pozivnica && git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build        # ili ponovno prenesite public/build
php artisan migrate --force && php artisan optimize
```

## Instalacija na VPS (Ubuntu 24.04)

U primjerima zamijenite `vasa-domena.hr` i lozinke. DNS zapis domene mora pokazivati na poslužitelj prije koraka 6.

### 1. Paketi

```bash
sudo add-apt-repository ppa:ondrej/php && sudo apt update
sudo apt install nginx mariadb-server git unzip \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-gd php8.4-intl php8.4-zip php8.4-mbstring php8.4-xml php8.4-curl php8.4-bcmath
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install nodejs
sudo mysql_secure_installation
```

Za učitavanje fotografija u `/etc/php/8.4/fpm/php.ini` postavite, pa pokrenite `sudo systemctl restart php8.4-fpm`:

```ini
upload_max_filesize = 20M
post_max_size = 24M
memory_limit = 256M
```

### 2. Baza

```sql
-- sudo mysql
CREATE DATABASE pozivnica CHARACTER SET utf8mb4 COLLATE utf8mb4_croatian_ci;
CREATE USER 'pozivnica'@'localhost' IDENTIFIED BY 'JAKA_LOZINKA';
GRANT ALL PRIVILEGES ON pozivnica.* TO 'pozivnica'@'localhost';
```

### 3. Aplikacija

Radite kao običan korisnik sa `sudo` pravima, ne kao root. Repozitorij sadrži vašu fotografiju i brojeve telefona, pa mora biti **privatan**. Za pristup s poslužitelja izradite ključ i dodajte ga na GitHubu u *Settings → Deploy keys* (samo čitanje):

```bash
ssh-keygen -t ed25519 -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub      # ovo zalijepite na GitHub
```

```bash
sudo mkdir -p /var/www/pozivnica && sudo chown $USER:$USER /var/www/pozivnica
git clone git@github.com:KORISNIK/REPOZITORIJ.git /var/www/pozivnica
cd /var/www/pozivnica
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env
php artisan key:generate
nano .env                      # APP_URL, DB_USERNAME, DB_PASSWORD
sudo chown $USER:www-data .env && chmod 640 .env   # web-poslužitelj ga mora moći pročitati
php artisan migrate --force
php artisan storage:link
php artisan wedding:photo PUTANJA/DO/FOTOGRAFIJE.jpg   # ili je kasnije učitajte u Postavkama
php artisan admin:create
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo -u www-data php artisan optimize
```

Demo podaci se ne prenose: baza na poslužitelju počinje prazna, a imena, datume, raspored dana, kontakte, boje i cvijeće upišite u Postavkama.

`DB_HOST=127.0.0.1` radi uz korisnika `@'localhost'` na standardnoj MariaDB instalaciji. Ako prijava ne uspije, postavite `DB_HOST=localhost`.

### 4. Nginx

```bash
sudo cp deploy/nginx.conf /etc/nginx/sites-available/pozivnica
sudo nano /etc/nginx/sites-available/pozivnica   # server_name
sudo ln -s /etc/nginx/sites-available/pozivnica /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

### 5. Vatrozid

```bash
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

### 6. SSL

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d vasa-domena.hr -d www.vasa-domena.hr --redirect
sudo certbot renew --dry-run
```

Certifikat se obnavlja automatski. Prijava u administraciju radi samo preko HTTPS-a jer je `SESSION_SECURE_COOKIE=true`.

### 7. Backup

Pristup bazi za root korisnika sustava, da lozinka ne stoji u skripti:

```bash
sudo tee /root/.my.cnf >/dev/null <<'CNF'
[client]
user=pozivnica
password=JAKA_LOZINKA
CNF
sudo chmod 600 /root/.my.cnf
sudo install -m 700 deploy/backup.sh /usr/local/bin/pozivnica-backup
sudo /usr/local/bin/pozivnica-backup
echo '15 3 * * * root /usr/local/bin/pozivnica-backup >> /var/log/pozivnica-backup.log 2>&1' | sudo tee /etc/cron.d/pozivnica-backup
```

Backup se sprema u `/var/backups/pozivnica` i čuva 30 dana. Povremeno ga kopirajte i izvan poslužitelja, npr. sa svog računala:

```bash
rsync -av root@vasa-domena.hr:/var/backups/pozivnica/ ./backup-pozivnica/
```

Vraćanje podataka:

```bash
gunzip -c /var/backups/pozivnica/baza-DATUM.sql.gz | sudo mysql pozivnica
sudo tar -xzf /var/backups/pozivnica/slike-DATUM.tar.gz -C /var/www/pozivnica/storage/app
sudo -u www-data php /var/www/pozivnica/artisan cache:clear
```

### 8. Nova verzija

```bash
cd /var/www/pozivnica
bash deploy/update.sh
```

Skripta prvo napravi backup, zatim uključi stranicu „Stranica se upravo ažurira”, preuzme novu verziju iz gita, nadogradi pakete i bazu te ponovno otvori stranicu. Ako nešto ne uspije, stranica ostaje u održavanju i ispisuje se kako je vratiti. Potreban je backup iz koraka 7.

## Prije slanja pozivnica

- Provjerite da je `APP_DEBUG=false` i da `https://vasa-domena.hr/admin` traži prijavu.
- Otvorite stranicu na mobitelu i pošaljite probni odgovor, pa ga obrišite u administraciji.
- Pošaljite poveznicu sebi na WhatsApp i Viber i provjerite sliku. Aplikacije pamte pregled, pa fotografiju, imena i datum postavite prije prvog slanja.
- U Postavkama odredite broj stolova i zadani kapacitet.

## Privatnost

Stranica šalje `noindex` u zaglavlju i meta oznaci. Fontovi, ikone i avatari poslužuju se lokalno, bez vanjskih servisa. Tko ima poveznicu, može otvoriti pozivnicu; popis gostiju vide samo administratori.
