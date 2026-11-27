# Veřejný web Restyl Energy – inventář

Zjišťováno 26. 11. 2026 z veřejného webu `https://www.restylenergy.cz/`.
Tento inventář je předběžný; před migrací jej porovnat s exportem a potvrzením
vlastníka. `robots.txt` uvádí crawl-delay 3 sekundy a sitemap index
`/sitemap_index.xml`.

## URL ze sitemap

Stránky:

- `/`
- `/podminky/`
- `/zasady-zpracovani-osobnich-udaju/`
- `/fotovoltaika/`
- `/rekuperace/`
- `/studie/`
- `/tepelne-cerpadlo/`
- `/chytra-domacnost/`
- `/o-nas/`
- `/kontakt/`

Příspěvky a archiv:

- `/blog/`
- `/komunitni-energetika-pro-mesta-a-obce/`
- `/zkusenosti-z-realizace-fotovoltaicke-elektrarny-na-strese-rodinneho-domu-cast-1-porizeni/`
- `/nastaveni-baterii-na-zimni-letni-provoz/`

## Další odkazy objevené na úvodu

Kategorie:

- `/category/vse/`
- `/category/technicke-newslettery-pokyny-a-navody/`
- `/category/fotovoltaika/`
- `/category/tepelna-cerpadla/`
- `/category/chytra-domacnost/`
- `/category/rekuperace/`
- `/category/studie/`

Veřejné WordPress REST API vrací metadata pro 12 stránek, včetně `/admin/`
s titulkem „Špatná adresa administrace“. Tato cesta není ve veřejné sitemap ani
v navigaci úvodu; není proto považována za veřejnou stránku k migraci bez dalšího
potvrzení. Obsah většiny builderových stránek je v REST API prázdný, a proto se
pro jejich obsah používá veřejné vykreslené HTML, nikoli neúplné REST pole.

## Pozorované rozhraní a média

- WordPress používá BeTheme; úvod má horní kontaktní lištu, logo a hlavní
  navigaci, tmavý hero s energetickým pozadím, nabídku pěti služeb, kontaktní
  výzvu, sekci „Zajišťujeme“, sekci o systému na míru, členství a tři články.
- Veřejné screenshotové pozorování úvodu potvrzuje tmavý hero, bílé
  bezpatkové písmo a širokou horní navigaci. Typografie v HTML odkazuje na
  Open Sans a Outfit.
- Web načítá styly BeTheme, child theme a generované CSS stránky; ikony,
  logo a část obrázků jsou na `media.smtx.cz`. Článkové obrázky jsou i ve
  WordPress uploads. CSS pozadí, fonty a video je nutné inventarizovat zvlášť;
  samotný HTML import je nezachová.
- Zobrazené kontakty na úvodu jsou e-mail `poptavky@restyl.cz` a telefon
  `+420 605 789 775`. Údaje a odkazy dalších stránek je nutné ověřit s
  vlastníkem, protože předběžná kontrola zaznamenala jejich nesrovnalosti.
- Veřejný obsah formuláře neprokazuje jeho serverové zpracování ani příjemce.
  Při průzkumu neposílat poptávku; implementaci a produkční doručování ověřit
  samostatně.
