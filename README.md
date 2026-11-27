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

Pokud je projekt na síťovém disku a po jeho opětovném připojení Docker vrací
chyby přístupu k souborům tématu, může být připojení disku v Docker Desktopu
zastaralé. Ověřte připojení disku a případně restartujte Docker Desktop;
restart ovlivní i ostatní běžící kontejnery.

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
Téma obsahuje lokální podmnožiny písem Open Sans, Outfit a Source Sans Pro; příslušné licence
OFL jsou uložené ve složce `web/themes/custom/restylenergy/fonts`.

Fotografie týmu na stránce Kontakt mají lokálně připravené průhledné výřezy
v `web/themes/custom/restylenergy/images/team`. Téma je zobrazuje místo šesti
konkrétních původních fotografií, aniž by měnilo redakční obsah. Při výměně
fotografie v Drupalu se nový obrázek zobrazí bez této úpravy; případný nový
výřez a odpovídající pravidlo v `css/contact.css` je třeba připravit zvlášť.

Lokální snapshot lze ověřit bez síťového přístupu:

```sh
python3 scripts/import_public_content.py --check
```

Obnovení veřejného snapshotu vyžaduje záměrný síťový požadavek:

```sh
python3 scripts/import_public_content.py --fetch --force
python3 scripts/import_public_content.py --check
```

Importer ukládá stránky, vložená média, obrázky na pozadí z BeTheme CSS i
odloženě načítané obrázky galerií do lokálního snapshotu. Drupal při importu
spravuje tato média jako lokální soubory.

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
docker compose exec -T drupal vendor/bin/drush php:script /var/www/html/scripts/migrate_article_teasers.php
docker compose exec -T drupal vendor/bin/drush php:script /var/www/html/scripts/test_drupal_format.php
docker compose exec drupal vendor/bin/drush cr
```

Importer vytváří a aktualizuje obsah podle lokálního snapshotu, nemaže uzly a
nepřepisuje ručně změněné stránky; případný konflikt oznámí. Po importu je web
dostupný na `http://127.0.0.1:8082/` a zachycené e-maily jsou v Mailpitu na
`http://127.0.0.1:8027/`. Kontejner zpřístupňuje `content/` a `scripts/` pouze
pro čtení. Produkční nasazení a SMTP vyžadují samostatnou konfiguraci.

## Správa článků

V administraci zvolte **Obsah → Přidat obsah → Článek**. Vyplňte nadpis,
obsah, případně souhrn, náhledový obrázek s alternativním textem a kategorie.
Po publikování se článek automaticky objeví na `/blog` a v příslušných
kategoriích; nepublikované články se ve výpisu nezobrazují. Výpis řadí články
od nejnovějších a po 12 položkách je stránkuje. Kategorie „Vše“ obsahuje
všechny publikované články, i když ji u článku nezvolíte. Není-li vyplněn
souhrn, výpis použije začátek obsahu.
Další kategorie lze založit ve slovníku **Kategorie článků** v administraci
taxonomie a následně je přiřadit článkům.

Migrační skript výše doplňuje původním článkům souhrny a náhledy z importovaného
archivu pouze tehdy, pokud příslušné pole ještě není vyplněné. Existující
redakční hodnoty nepřepisuje.

Integraci výpisů lze ověřit příkazem
`docker compose exec -T drupal vendor/bin/drush php:script /var/www/html/scripts/test_article_listing.php`.
Test vytvoří dočasné články a kategorii a po dokončení je odstraní.
# www-restylenergy
