#!/usr/bin/env bash
# Nadogradnja na zadnju verziju iz gita. Pokreće je korisnik koji ima sudo, ne root:
#   bash deploy/update.sh
set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/pozivnica}"
WEB_USER="${WEB_USER:-www-data}"
BACKUP_CMD="${BACKUP_CMD:-/usr/local/bin/pozivnica-backup}"

if [[ $EUID -eq 0 ]]; then
    echo "Pokrenite kao običan korisnik sa sudo pravima, ne kao root." >&2
    exit 1
fi

# Cijela skripta učitana je prije izvođenja, jer je git usput može zamijeniti novom.
main() {
    cd "$APP_DIR"

    if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
        echo "Na poslužitelju postoje nespremljene izmjene koda. Ništa nije promijenjeno:" >&2
        git status --short --untracked-files=no >&2
        exit 1
    fi

    git fetch --quiet
    sudo "$BACKUP_CMD"

    trap 'give_to_web; echo "Nadogradnja nije uspjela, a stranica je ostala u održavanju. Nakon popravka: sudo -u $WEB_USER php artisan up" >&2' ERR
    sudo -u "$WEB_USER" php artisan down --render="errors::503" --retry=60

    sudo chown -R "$USER:$WEB_USER" storage bootstrap/cache
    git merge --ff-only --quiet '@{upstream}'
    # Predmemorija stare verzije ne smije utjecati na novu; optimize je kasnije ponovno izradi.
    find bootstrap/cache -maxdepth 1 -name '*.php' -delete
    composer install --no-dev --optimize-autoloader --no-interaction
    npm ci
    npm run build
    php artisan migrate --force
    give_to_web

    sudo -u "$WEB_USER" php artisan optimize
    sudo -u "$WEB_USER" php artisan up
    echo "Nadograđeno na: $(git log -1 --format='%h %s')"
}

give_to_web() {
    sudo chown -R "$WEB_USER:$WEB_USER" storage bootstrap/cache
    sudo chmod -R ug+rwX storage bootstrap/cache
}

main "$@"
exit
