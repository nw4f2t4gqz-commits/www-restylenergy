# Restyl Energy

Samostatný Drupal projekt pro web Restyl Energy. Projekt má vlastní Composer
závislosti, image, konfiguraci, soubory a databázi. Lokální vývoj používá
oddělený MariaDB kontejner a Mailpit; produkční návrh počítá se samostatnou
databází a uživatelem na sdíleném MariaDB serveru Synology.

## Předpoklady

- Docker Engine a Docker Compose v2.
- Přístup k Docker Hubu pro stažení Composer, PHP, MariaDB a Mailpit image.
- Volné lokální porty `127.0.0.1:8082` a `127.0.0.1:8027`.

## Lokální spuštění

V kořeni projektu:

```sh
cp -n .env.example .env
docker compose config --quiet
docker compose up -d --build
docker compose ps
```

Počkejte, až databáze naběhne, a nainstalujte Drupal pouze do nové prázdné
databáze:

```sh
docker compose exec drupal sh -lc \
  'vendor/bin/drush site:install standard -y \
    --db-url="mysql://${DB_USER}:${DB_PASSWORD}@${DB_HOST}:${DB_PORT}/${DB_NAME}" \
    --site-name="Restyl Energy (local)"'
```

Použité DB proměnné jsou dostupné uvnitř kontejneru. Lokální Mailpit UI je na
`http://127.0.0.1:8027`; odchozí pošta se zachytává a neposílá příjemcům.
Drupal běží na `http://127.0.0.1:8082` a posílá hlavičku `X-Robots-Tag:
noindex, nofollow`.

Pro českou administraci:

```sh
docker compose exec drupal vendor/bin/drush pm:enable language locale -y
docker compose exec drupal vendor/bin/drush language:add cs
docker compose exec drupal vendor/bin/drush config:set system.site default_langcode cs -y
docker compose exec drupal vendor/bin/drush cache:rebuild
```

Všechna lokální hesla jsou určena pouze pro vývoj. Skutečné přihlašovací údaje
neukládejte do repozitáře. Produkční nasazení, SMTP, síťová omezení administrace
a sdílený MariaDB server vyžadují samostatnou konfiguraci a ověření.

## Obsah a implementace

Veřejný web se inventarizuje podle sitemap, interních odkazů a dodaných podkladů.
Vlastní Drupal kód patří do `web/modules/custom/restylenergy_site` a
`web/themes/custom/restylenergy`. Produkční image musí obsahovat vlastní téma a
modul; image projektu `/Volumes/web/www-restyl` se pro Energy nepoužívá.

Lokální snapshot lze ověřit bez síťového přístupu:

```sh
python3 scripts/import_public_content.py --check
```

Obnovení veřejného snapshotu vyžaduje záměrný síťový požadavek:

```sh
python3 scripts/import_public_content.py --fetch --force
python3 scripts/import_public_content.py --check
```

Po první instalaci Drupalu nastavte češtinu, vlastní typy obsahu, bezpečný HTML
formát, modul, téma a naimportujte obsah:

```sh
docker compose exec drupal vendor/bin/drush pm:enable language locale -y
docker compose exec drupal vendor/bin/drush language:add cs
docker compose exec drupal vendor/bin/drush en restylenergy_site -y
docker compose exec drupal vendor/bin/drush theme:enable restylenergy -y
docker compose exec drupal vendor/bin/drush config:set system.theme default restylenergy -y
docker compose exec -T drupal vendor/bin/drush php:script /var/www/html/scripts/configure_drupal.php
docker compose exec -T drupal vendor/bin/drush php:script /var/www/html/scripts/import_into_drupal.php
docker compose exec -T drupal vendor/bin/drush php:script /var/www/html/scripts/test_drupal_format.php
docker compose exec drupal vendor/bin/drush cr
```

Importer vytváří a aktualizuje obsah podle lokálního snapshotu, nemaže uzly a
nepřepisuje ručně změněné stránky; případný konflikt oznámí. Po importu je web
dostupný na `http://127.0.0.1:8082/` a zachycené e-maily jsou v Mailpitu na
`http://127.0.0.1:8027/`. Kontejner zpřístupňuje `content/` a `scripts/` pouze
pro čtení. Produkční nasazení a SMTP vyžadují samostatnou konfiguraci.
# www-restylenergy
