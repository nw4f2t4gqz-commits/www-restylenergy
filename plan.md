# Plán: Restyl Energy jako náhrada stávajícího webu

## Cíl a východiska

Vytvořit samostatný, redakčně spravovatelný web v `/Volumes/web/www-restylenergy`, který nahradí `https://www.restylenergy.cz/` a bude odpovídat jeho veřejným stránkám, obsahu, vzhledu i fungování. Cílem je shoda 1:1, nikoli pouze podobný design. Rozsah zahrnuje všechny veřejné stránky, články, archivy, navigaci a funkce zjištěné při inventarizaci. Vlastník potvrdil oprávnění k použití obsahu a návrhu; nesrovnalosti původního webu se před nasazením ověří a opraví.

Použít stejnou technologickou rodinu jako u projektu `/Volumes/web/www-restyl`: vlastní Drupal 11 projekt spravovaný Composerem, PHP 8.3, Apache, Drush 13, MariaDB 11.4, Docker Compose a Mailpit pro lokální poštu. Energy bude mít vlastní Drupal instalaci, kód, konfiguraci, soubory a databázi. Na Synology může Energy sdílet jednu službu/server MariaDB s Restylem, ale musí používat vlastní databázi a samostatného databázového uživatele s přístupem pouze k ní; databázové schéma ani přihlašovací údaje se sdílet nebudou. Produkčním cílem je Synology s Docker Compose. Původní web je dle jeho sitemap a robots.txt WordPress; nejde tedy o prosté přenesení původního CMS. Projekt Restyl je podle svého README lokální prototyp, nikoli hotová 1:1 kopie ani produkční řešení.

## Zjištěný rozsah

- Veřejná sitemap obsahuje 10 stránek: úvod, služby `/studie/`, `/fotovoltaika/`, `/tepelne-cerpadlo/`, `/rekuperace/`, `/chytra-domacnost/`, dále `/o-nas/`, `/kontakt/`, `/podminky/` a `/zasady-zpracovani-osobnich-udaju/`.
- Sitemap příspěvků obsahuje `/blog/` a tři články. Na úvodu jsou odkazy na kategorie článků; ty a případné další stránky mimo sitemap je nutné dohledat procházením odkazů, včetně stránkování, příloh a kotev. Sitemap není důkazem úplnosti.
- Úvod obsahuje horní kontaktní lištu, logo a menu, výrazný hero, rozcestník služeb, kontaktní výzvu, další informační sekce, články a patičku. Kontaktní stránka obsahuje údaje týmu, mapový odkaz a poptávkový formulář.
- Při předběžné kontrole se některé zobrazované kontakty a jejich `tel:`/`mailto:` odkazy liší. Před nasazením ověřit správné hodnoty s vlastníkem, nikoli je bez ověření měnit či považovat za správné.
- Obsah, stav formulářů, cookie souhlasu, analytiky, SEO a interakcí je třeba podrobně ověřit; nejsou dosud kompletně zmapovány. Veřejný web nemusí odhalovat chování backendu, příjemce zpráv ani administraci.

## Úkoly a postup realizace

### 1. Inventarizace a referenční podklady

1. Ze sitemap, interních odkazů a případného exportu od vlastníka sestavit úplný seznam URL, jejich variant s lomítkem, přesměrování, kotvy, typy stránek, kategorie, články, metadata, dokumenty a assety. Zaznamenat stavové kódy a kanonické adresy. Ověřit i stránky nevedené v sitemap.
2. Na desktopu, tabletu a mobilu zachytit referenční screenshoty celých stránek a stavy menu, navigace, formuláře, případného cookie dialogu, animací a dalších interakcí. Identifikovat fonty, barvy, rozměry, obrázky, SVG, pozadí a videa. Zaznamenat viewport, prohlížeč, měřítko a datum podkladů.
3. Zdokumentovat pole, povinnost a validace formulářů, úspěch a chyby, antispam, případná napojení, cookies, analytiku a externí služby. Neodesílat reálné poptávky při průzkumu; neověřitelné serverové chování a příjemce potvrdit s vlastníkem.
4. Vyžádat oficiální export obsahu a originální média/fonty či jiné oprávněné zdroje, pokud je veřejný web neposkytne v potřebné kvalitě. Chybějící či neověřitelné části vést jako otevřené body, nikoli nahrazovat domněnkami.

### 2. Samostatný projekt a lokální prostředí

1. Připravit samostatný Composer projekt a image s vlastním Drupal tématem a modulem; využít jako předlohu Dockerfile, Compose, konfiguraci a postupy Restylu po kontrole vhodnosti. Image `www-restyl` bez úpravy není cílovým image Energy, protože obsahuje původní téma a modul.
2. Oddělit název Compose projektu, image, porty, databázi, volume, soukromé soubory a konfiguraci Energy od stávajícího Restylu, aby projekty mohly běžet současně bez kolize či zásahu do cizích dat. V lokálním vývoji použít izolovanou databázi. Na Synology připojit Energy k vyhrazené databázi a účtu na společné službě/serveru MariaDB; databázový port nezveřejňovat do internetu a připojení povolit jen přes interní síť kontejnerů. Hesla a produkční údaje nedávat do repozitáře; lokální SMTP směřovat výhradně do Mailpitu.
3. Připravit opakovatelnou instalaci, českou administraci, řízenou Drupal konfiguraci, redakční role, cron, zálohování a zdokumentované spuštění. Testovací import spouštět pouze nad izolovanou instalací; používat kontrolu konfliktů a zálohu před změnou dat.

### 3. Migrace obsahu a URL

1. Navrhnout editovatelné typy obsahu pro stránky a články, kategorie, média a nabídku včetně pořadí a vztahů. Udržet texty, strukturu, titulky, datum, obrázky, alternativní texty, odkazy a SEO metadata podle inventáře; využít strukturovaná pole, kde jsou potřebná pro správu a věrné zobrazení.
2. Vycházet z importních postupů a testů Restylu, ale upravit je pro Energy a ověřit omezení: současný importer sanitizuje HTML, nezachovává všechny třídy a neimportuje formuláře, SVG, video, CSS pozadí ani patičku. Samotné přesměrování stávajícího importu na novou doménu nestačí pro 1:1 výsledek.
3. Vytvořit reprodukovatelný import s inventářem a hlášením chyb, kontrolou MIME a bezpečným zpracováním obsahu. Média a dokumenty uložit lokálně tam, kde to práva a technické podmínky dovolují; případné záměrné externí závislosti výslovně zaznamenat. Netahat ani nespouštět cizí skripty jako náhradu aplikace.
4. Zachovat existující veřejné adresy, kotvy a funkčnost odkazů. Pokud Drupal normalizuje koncové lomítko nebo adresu nelze zachovat, navrhnout a otestovat cílená 301 přesměrování bez řetězců a cyklů; prověřit kanonické URL, sitemap a SEO metadata. Úvodní stránku nastavit jako výchozí stránku Drupalu.

### 4. Design a funkce

1. Implementovat vlastní Drupal téma a šablony pro každou zjištěnou skupinu stránek, včetně hlavičky, menu, patičky, všech sekcí, stavů a responzivního zobrazení. Vycházet z referenčních podkladů, nikoli z vzhledu projektu Restyl. Použít správné originální assety a typografii.
2. Reprodukovat funkce z inventáře: navigaci včetně mobilní, kotvy, odkazy, případné animace, seznamy a detail článků, kategorie a stránkování, kontaktní formulář, mapu a případný cookie dialog. Při omezení pohybu zajistit použitelnou variantu; menu a formuláře musí fungovat i z klávesnice.
3. Formulář realizovat bezpečně v Drupalu podle ověřených polí a chování. Na lokálním prostředí vyzkoušet doručení do Mailpitu, validaci, souhlas, ochranu proti spamu a srozumitelné chyby. Produkční SMTP, odesílatele, příjemce, doručení a nakládání s osobními údaji potvrdit s vlastníkem; bez konfigurace nesmí formulář předstírat úspěch.
4. Ověřit redakční úpravy a jejich uložení bez narušení vzhledu každého typu stránky; nepovolovat editorům zbytečně neomezené HTML. Cookies a externí integrace přenést podle ověřeného chování a platných požadavků, nikoli domněle.

### 5. Ověření shody a akceptace

1. Pro každou nalezenou veřejnou URL ověřit odpověď, obsah, odkazy, média, metadata, původní cesty a případné přesměrování; porovnat inventář před a po migraci. Žádná známá stránka, příloha ani funkce nesmí chybět bez výslovně schválené výjimky.
2. Porovnat screenshoty originálu a nové verze ve stejném prohlížeči a viewportech alespoň 1440 × 900, 768 × 1024 a 390 × 844, u každé stránky a důležitých interakčních stavů. Před měřením stabilizovat fonty, čas, animace a dynamický obsah; každé maskování zdůvodnit.
3. Cílová automatizovaná tolerance pro nemaskované oblasti je nejvýše 1 % odlišných pixelů při rozdílu větším než 8 z 255 alespoň v jednom barevném kanálu. Vizuálně zkontrolovat i menší rozdíly, zalamování textu a ořezy. Výsledek pixelového testu sám o sobě nestačí: všechny viditelné rozdíly a výjimky musí schválit vlastník.
4. Ověřit formuláře úspěšně i chybově včetně skutečného zachycení zprávy, všechny navigační stavy, kontaktní a mapové odkazy, klávesnici, mobilní menu, redakční round-trip, chybovou stránku, odkazy a média. Spustit relevantní automatizované testy a kontrolu konfigurace Compose i Drupalu; zjištěné chyby odstranit.
5. Zkontrolovat nezávislost nové instalace na staré: vlastní Drupal kód, konfigurace, soubory, databáze a databázový účet. Ověřit zálohu a obnovu Energy databáze i médií samostatně, přestože produkční databáze běží na společném MariaDB serveru. Připravit přehled nedostatků, odchylek a předávací checklist; finální vzhled, obsah i provoz odsouhlasí vlastník.

### 6. Produkční nasazení a návratový plán

1. Zjistit konkrétní parametry Synology, existující síť, reverse proxy, TLS, DNS, úložiště, zálohování a oprávnění. Ověřit možnost bezpečného připojení Energy ke stávající službě/serveru MariaDB a její verzi; nevytvářet druhý databázový server, pokud sdílená služba vyhoví výkonem, kompatibilitou a provozními požadavky. Připravit produkční Compose a vlastní image se samostatnými volumes, bezpečným nastavením Drupalu, důvěryhodnými proxy a hosty, HTTPS a omezenou správou; pro Energy vytvořit samostatnou databázi a omezeného databázového uživatele. Databázi nezveřejňovat mimo interní síť a zajistit samostatnou zálohu i obnovu databáze Energy. Vývojový Mailpit ani vývojové heslo do produkce nepatří.
2. Na neveřejném stagingu nebo dočasné adrese ověřit kompletní build, obnovu záloh, produkční konfiguraci, SMTP a cron, přitom zamezit indexaci. Produkční doménu, DNS a stávající web neměnit bez samostatného souhlasu a připraveného postupu.
3. Před přepnutím uložit ověřitelnou zálohu původního webu a jeho nastavení, provést závěrečnou synchronizaci obsahu, domluvit způsob přepnutí a schválit změny. Po přepnutí ověřit HTTPS, všechny URL a přesměrování, formulář včetně doručení, indexaci a provozní logy.
4. Mít konkrétní postup vrácení DNS/proxy a původního webu včetně zachování dat vzniklých po přepnutí. Produkční uvedení nesmí proběhnout, dokud není otestována obnova a dořešeny otevřené body.

## Otevřené vstupy

- Přístup k exportu původního webu a originálním médiím, případně potvrzení jejich úplnosti.
- Produkční SMTP a příjemci formulářů, pravidla antispamu, souhlasy a případné externí služby.
- Správné kontaktní odkazy a další zjištěné nesrovnalosti; potvrzení vlastníkem.
- Konkrétní přístup a parametry Synology, image registry, DNS, TLS a postup schválení přepnutí.

Plán nezahrnuje okamžité spuštění migrace ani zásahy do existujícího webu či jeho dat. Sdílený je pouze databázový server; databáze, uživatelé, oprávnění, konfigurace a soubory obou webů zůstávají oddělené.
