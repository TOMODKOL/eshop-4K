---
name: "pohoda"
description: "Práce s Pohodou 4 KLUCI OD KOL: navádění dokladů, příjemky, skladové karty, banka a likvidace, GP, Zásilkovna, mServer/XML, API, exporty a importy. Použij při čemkoli, co se týká Pohody."
---

# Pohoda – 4 KLUCI OD KOL s.r.o. (IČO 08576726)

> **Aktuální verze skillu:** tento text mohl být načtený na začátku chatu a mezitím se změnit. Když uživatel napíše „aktualizuj skilly“ (nebo před větší prací v dlouhém chatu), přečti si aktuální soubory z GitHubu, repozitář **TOMODKOL/eshop-4k**: `plugins/4kluciodkol/skills/bsadmin/SKILL.md`, `…/pohoda/SKILL.md`, `…/popisy-produktu/SKILL.md` (verze je v `plugins/4kluciodkol/.claude-plugin/plugin.json`). Když se liší od toho, co máš načtené, řiď se verzí z GitHubu a krátce napiš, co se změnilo. Nový chat kvůli tomu zakládat není potřeba.

Komunikace česky, formálně (vykání). Méně je více. Dokumenty bezpatkovým písmem.
Stormware Pohoda SQL E1 běží v iPodnik Cloud (vzdálený server, bez Office, bez admin práv – instalace dělá podpora iPodniku).

### Co patří sem a co do skillu bsadmin
- **Sem (pohoda):** vše, co se děje uvnitř Pohody – doklady a jejich navádění, banka, pokladna, likvidace, DPH, dodavatelé (účty, specifika faktur, proformy), mServer, XML a SQL, ovládání Pohody na vzdálené ploše, pomocník na PC, exporty a statistiky. U skladových karet jen **technika**: jak kartu, členění nebo parametr založit a změnit přes XML, ID, pole a omezení.
- **Do bsadmin:** vše, co vidí zákazník na 4kluciodkol.cz a jak se tam dostane – jak se karta jmenuje, do jaké kategorie patří a jaké hodnoty parametrů má kvůli filtrům, popisy, fotky, CSV importy a ovládání BSADMIN, design, SEO, e-maily.
- **Překryv** (např. nová karta zboží): pravidlo je jen v jednom skillu a druhý na něj odkazuje jednou větou. Nové pravidlo zapsat podle toho, KDE se provádí (v Pohodě / v BSADMIN), ne podle tématu.

## 1. Základní pravidla (platí vždy)
- Zápis do Pohody: doklady dodavatelů (karty, příjemky, FP, úhrady) a bankovní výpisy Claude zapisuje SÁM a uživatel dostane přehled (od 15. 11. 2026, potvrzeno 27. 11.: „máš veškeré přístupy, nemusíš se ptát“). Ptát se jen u nejasností (kap. 4, bod 5) a před mazáním. Po každém XML zkontrolovat odpověď.
- Čtení přes mServer (zda je doklad zaevidován, stav zásob, kontroly) dělat automaticky bez ptaní.
- Vždy vyplnit „Datum KH DPH“ u faktur i pokladních dokladů.
- Předkontace: na dokladech, které Claude zakládá, vyplnit, pokud je zřejmá z dřívějších dokladů stejného dodavatele (zboží = „Zboží“, úhrada FP z pokladny = „1Pv“); jinak nechat prázdnou pro účetní. V bankovních kontrolách předkontace nekontrolovat ani nezmiňovat.
- Příkazy pro PowerShell vždy psát včetně `cd D:\Pomocnik` jako prvního příkazu.
- Uzavřené období: doklad s dnešním datem a poznámkou v textu.
- Pokladní doklady zaokrouhlit na celé koruny.
- Nikdy Ctrl+A v Pohodě. Před změnami záloha.
- Hesla, tokeny a platby zadává vždy uživatel.
- Opravovat data u zdroje v Pohodě raději než pravidly v analytice.
- Párování bankovních plateb s doklady dělá vždy Claude sám – uživatele o spárování nikdy nežádat (23. 11. 2026).
- Uživatel nedělá žádné exporty dat (ani jednorázově, ani pravidelně). Data z Pohody si Claude stahuje sám přes mServer (24. 11. 2026).
- Účetní: Šárka Krčálová (FISA, ekonom@fisacz.cz).

## 2. Přístupy, API a pomocník
### mServer
- https://4klok.ipodnik.com:4444 (záložně IP 46.234.98.193), uživatel Pohody „Ota“, běží 5:00–0:45 jako služba iPodniku (rozvrh prodloužen 16. 11. 2026), přístup jen z pevné IP kanceláře.
- Certifikát připnut otiskem 6A1BC24C5ACF3B270B35026A0A67E2FCEF5571BC (platný do 31. 5. 2027), hlavička STW-Authorization, kódování přihlášení windows-1250.
- Vrací-li 500, uživatel ho musí zastavit a spustit (STOP/START) pod jiným uživatelem na serveru iPodniku.
- Agendy, které má Claude spravovat: Banka, Přijaté faktury, Příjemky, Pokladna, Přijaté zálohové faktury, Ostatní pohledávky, Příkazy k úhradě, Interní doklady, Zásoby.

### Fronta XML (firemní OneDrive)
- PC: D:\User\OneDrive - 4 KLUCI OD KOL s.r.o\Pomocnik; Mac: ~/Library/CloudStorage/OneDrive-4KLUCIODKOLs.r.o/Pomocnik.
- mServer\k_odeslani → odeslano / odpovedi / chyby. Pomocník odesílá každou minutu soubory starší 20 s.

### Pomocník na firemním PC „kancl“ (Windows 11 Home)
- Skripty PowerShell 5.1 v D:\Pomocnik, údaje šifrované DPAPI pro každý Windows účet. Úlohy v Plánovači, složka \Pomocnik, spouštěné skrytě přes wscript skryte.vbs.
- Fio 6:41 a 18:11 (API periods, účty CZK a EUR) → Fio\<účet>\.
- mServer každou minutu 5:01–23:59 (úloha „mServer“ v \Pomocnik: denně 5:01, opakovat každou minutu po dobu 19 h 40 min; config.ps1 `$MServerOd = 5`, `$MServerDo = 24`). POZOR (ověřeno 17. 11. 2026): po půlnoci pomocník XML neodesílá – hodina 0 je pro skript mimo rozsah, i když služba mServer běží do 0:45. XML podané po půlnoci odejde až v 5:01. Na noční čtení skladu použít export z BSADMIN (Zásoby → SQL filtr → pravé tlačítko → Export zobrazených produktů → uložit do \\tsclient\Pomocnik). instalace.ps1 má ještě staré časy 7:01/16 h – při reinstalaci opravit.
- Po změně časů v config.ps1 nestačí Start-ScheduledTask – zkontrolovat i spouštěč úlohy.
- Posta (info@) a Posta-Tomas (tomas@, účet Tomas) každých 10 min, IMAP Forpsi jen pro čtení. Neukládá e-maily od info@4kluciodkol.cz.
- Aspire každou hodinu 5:21–23:21 (B2B cyklo.aspire.cz → ISDOC + PDF).
- ROZVRH: všechny úlohy pomocníka i plánované úlohy Clauda běží v plném rozvrhu 5–24 h (config.ps1 `$MServerOd = 5`, `$MServerDo = 24`; časy úloh na KANCL v uprav-rozvrh.ps1). Nikdy nepoužívat staré časy 7–22 / 7–23.
- Fotky-FTP každých 5 min 5:02–23:57 (od 27. 11. 2026; fotky-auto.ps1 → nahraj-fotky.ps1 -Ostre -Tise; fotky-auto si interval sám přenastaví, kdyby byl jiný): posílá frontu CSV z Fotky\Importy robotům BSADMIN (viz skill bsadmin) a nahrává nové soubory z OneDrive\Pomocnik\Fotky\<Značka> na FTP e-shopu (ftp.bsshop.cz, Obrázky/Eshop/<Značka>) přes WinSCP (FTPS, certifikát BSSHOP podle otisku v stav\ftp_eshop_otisk.txt); jen chybějící, nic nepřepisuje, přeskakuje složky Smazat a Nazvy a originály s mezerami/velkými písmeny v názvu.
- Zásilkovna: z e-mailu stáhne PDF a CSV podle token odkazů → Faktury\Zasilkovna\RRRR.
- KCK každou hodinu 5:26–23:26 (kck.ps1 přes curl.exe – PowerShell 5.1 špatně čte cookies KCK; přihlášení POST /default.aspx logEmail=IČO, logPass, logAdd=send; seznam /profil-edit/pe27/, export ?id=ČÍSLO&export=xml|csv, PDF /DownloadDocument.ashx; odkazy v HTML mají apostrofy a holou &) → Faktury\KCK\RRRR. XML KCK obsahuje kód, název, cenu po slevě a EAN.
- Cyklomax každou hodinu 5:31–23:31 (cyklomax.ps1 přes curl.exe, úloha \Pomocnik\Cyklomax z uloha-cyklomax.ps1, údaj nastav-udaj.ps1 cyklomax = e-mail + heslo; přihlášení POST /forms/ odeslano=true, part=login, back, e-mail=@ (past na roboty, nechat „@“), login, heslo, remember=on; seznam /konto/fakturace, PDF a CSV ?id=ID&format=pdf|csv; bere doklady od 25. 11. 2026) → Faktury\Cyklomax\RRRR\Cyklomax_<VS>.pdf + .csv (CSV: kód, množství, ceny bez/s DPH, název, EAN). Log logy\cyklomax_RRRR-MM.log.
- Wahoo každou hodinu 5:46–23:46 (wahoo.ps1, úloha \Pomocnik\Wahoo z uloha-wahoo.ps1; od 2. 12. 2026): B2B b2b.wahoofitness.com je Shopify bez hesla – přihlašuje se jednorázovým kódem poslaným na info@. Curl nestačí (Shopify vrací 406/429 „Verifying your connection“), skript proto skrytě spouští Microsoft Edge s vlastním profilem D:\Pomocnik\stav\wahoo_edge a ovládá ho přes DevTools (port 9341): napíše e-mail, stiskne Enter, kód si přečte ze schránky info@ (údaj posta_info, jen čtení) a zadá ho. Přihlášení si Edge pamatuje, kód žádá jen po vypršení. Kódy Wahoo k dohledání čte z Pomocnik\Ceníky\Wahoo\hledat.txt („KÓD;poznámka“), výsledek doplňuje do ...\Wahoo\wahoo_produkty.csv (UTF-8, ;, sloupce kod;nazev;ean;moc_eur;cena_eur;typ;url;stazeno; moc_eur = MSRP, cena_eur = Dealer Cost) z /products/<handle>.js. Bez nového kódu se Edge nespouští. Ruční test: `wahoo.ps1 -Kod WFPRZ1S65 -Okno` (Edge viditelný). Log logy\wahoo_RRRR-MM.log.
- BikeBrothers (b2b.bikebrothers.cz, BIKE BROTHERS IMPORT s.r.o., B2B na BSSHOP; od 4. 12. 2026): feed stahuje feedy.ps1 („XML feed - API“, adresa s klíčem, bez přihlášení; údaj feed_bikebrothers) → Ceníky\BikeBrothers\BikeBrothers_feed.xml. Obsah: ~1 000 položek, kod, ean (jen ~60 %), nazev, kategorie (Značky | X), vyrobce, cena_bez_dph_moc/voc (CZK) a eurmoc/eurvoc, stav_zasob, dostupnost_dny, mastergroup, popis_1–3, obrázky. Značky: Silca, Thomson, Hirzl, Apidura, Rie:sel, Avona, ARC8, Faserwerk, Koba, Squirt, Exposure Lights, Fixplus, Kidreel, Timber!, Bikebrothers wheels/coffee. **Kódy karet BikeBrothers mají předponu BB** před kódem BikeBrothers (rozhodnutí Tomáše 4. 12. 2026) – jejich 7místné kódy se kříží s našimi (0006946 = u BB blatník Rie:sel, u nás kolo Cannondale). Platí pro nové i stávající karty: 4. 12. 2026 překódováno 100 karet (Silca, Apidura, Rie:sel, Faserwerk, Squirt, Fixplus) přes stk:update + ftr:id + stk:code (Pohoda kód u karty s pohyby změnit dovolí; web, Google i Heureka poznají produkt podle ID karty, kód je jen sku). Seznam: Ceníky\BikeBrothers\prekodovani_BB.csv. Párovat s feedem a s fakturou BB: kód karty = „BB“ + kód BB, kontrola podle EAN (BB má EAN jen u ~60 % položek). Nová karta se zakládá rovnou s BB kódem. Adresář: BIKE BROTHERS IMPORT, spol. s r.o., IČO 64257240, id 8554. Pro ostatní stránky B2B je bikebrothers.ps1 (údaj bikebrothers = e-mail + heslo, účet Marek Schauer): curl nestačí (po přihlášení vrací /login/), skript proto ovládá skrytý Edge přes DevTools jako wahoo.ps1 (port 9342, profil stav\bikebrothers_edge). Ruční: `bikebrothers.ps1 -Test | -Pruzkum | -Cesta /faktury/ -Soubor x.html | -Js '…' | -Okno`. V nabídce účtu jsou i Přehled objednávek (/objednavky/) a Přehled faktur (/faktury/).
- Feedy (feedy.ps1) denně 5:47 → Pomocnik\Ceníky\: Schindler (Schindler_feed.xml.gz, kód/EAN/výrobce/nákup s DPH/MOC/parametry/fotky), Levelsport POC_data.xml + LEZYNE_data.xml (kategorie, barva, velikost, fotky, bez cen) a POC_ceny.xml + LEZYNE_ceny.xml (mywac.cloud: VOC, MOC CZK/EUR, sklad). Zašifrované údaje: feed_schindler, levelsport, feed_aspire, feed_bikebrothers.
- Hlídač (hlidac\hlidac.ps1, úloha \Pomocnik\Hlidac) denně 6:12: nové výrobky ve feedech a změny Prodejní karet → stránka „Hlídač novinek a cen“ (podrobně skill bsadmin, oddíl Hlídač novinek a cen).
- Claude na PC soubory nemaže ani nepřesouvá – přesuny bude dělat pomocník.
- **B2B portály dodavatelů – být samostatný** (26. 11. 2026): nikdy nespoléhat na přihlášení zapamatované v prohlížeči ani na to, že se uživatel přihlásí. Vždy ho požádat, ať přihlašovací údaje uloží přes `nastav-udaj.ps1` (zašifrovaně), aby se pomocník přihlásil a stahoval sám. Když už údaj v `D:\Pomocnik\tajne\` existuje (např. paullange.xml), o uložení znovu NEŽÁDAT – chybí-li jen stahovací skript, napsat do důvodu „čeká na stahovací skript (Otík)“ a mezitím zkusit veřejný katalog dodavatele (kap. Pole nové karty).
- **Nová automatizace (poučení z 22. 11. 2026, „zvonek“ pro Todoist):**
  - Než uživatel cokoli instaluje nebo zakládá, ověřit každý článek řetězu: které konektory úloha opravdu dostane (Cloud úlohy s repozitářem nabízejí jen některé – např. Claude Code Remote ne), oprávnění, adresy a limity. Ověřit malým testem nebo dokumentací, ne předpokladem.
  - Předem uživateli říct celý plán, co bude dělat on a co se nainstaluje. Žádné instalace „pro jistotu“.
  - V pokynech, výzvách skriptů ani v e-mailech nikdy zástupné hodnoty (`trig_…`, „[doplnit]“). Vždy skutečná hodnota (dohledat ji – např. klientské číslo z faktury), nebo přesně, kde ji uživatel najde.
  - Po zápisu skriptu na KANCL soubor znovu stáhnout a ověřit obsah (aspoň velikost v bajtech), než ho cokoli spustí. Commit souboru, který jsem zapsal před pár sekundami, zapsal 27. 11. 2026 dvakrát starou verzi – mezi zápisem souboru a commitem počkat aspoň 10 s a po commitu vždy ověřit.
  - Opuštěnou variantu hned uklidit (soubory, úlohy, uložené údaje) a uživateli říct, co zůstalo.

### Další
- SQL: read-only login (db_datareader) na všechny databáze; rok 2024 je nenávratně ztracen.
- Fio API: endpoint periods neposouvá zarážku; v datech nejsou čísla karet.
- Revolut Business (Basic) nemá API a výpisy automaticky neposílá.
  - Umí ale exportovat MT940 a camt.053, které Pohoda načte přímo.
  - Postup uživatele: Domů → ⋯ → Výpisy → Výpis z účtu → měna → období → MT940 → „Sdílet“ e-mailem na tomas@. Každá měna zvlášť.
- Oberbank výpisy e-mailem neposílá. Uživatel každý den ukládá denní výpis jako **PDF** do `Pomocnik\Oberbank` (potvrzeno 27. 11. 2026). Claude ho načte do Pohody (účet OBCZ) a spáruje. MT940 (kap. 3, „Výpis Oberbank MT940“) zůstává jako záložní formát, když ho uživatel uloží.
- Fio: od 16. 11. 2026 načítá výpisy do Pohody Claude a uživatel ruční import ukončil.
- Od 17. 11. 2026 zpracovává do Pohody Claude všechny bankovní výpisy, aby se párovalo už při importu.
- Claude si uživatel říká „Otík“.
- Úkoly pro uživatele (např. uložit výpis Oberbank, smazat doklad) zapisovat do Todoist, projekt „Otík“ (platí i pro web a BSADMIN).
  - **Každý nový úkol MUSÍ mít termín** (`dueString`, výchozí „today“). Uživatel pracuje z přehledu Dnes – úkol bez termínu tam nevidí (opakovalo se 22. a 23. 11. 2026).
  - Po založení zkontrolovat ve výsledku nástroje, že úkol má `dueDate`. Když ne, hned doplnit.
  - Odložený úkol přejmenovat na „ODLOŽENO: …“ a termín mu zrušit, ať v přehledu Dnes nestraší.
  - Odškrtnutí je jen signál ke kontrole. Rozhoduje skutečný stav v Pohodě a ve složkách.
- Naplánované úlohy na KANCL (všechny s připojenými složkami):
  - „Oberbank – ranní kontrola výpisů“: Po–Pá v 7:37.
  - „Revolut – měsíční kontrola výpisů“: 2.–6. den v měsíci v 7:41.
  - Obě ověří stav přes mServer, načtou nalezené výpisy a v Todoistu aktualizují nebo odškrtnou úkol.
  - Vždy nejdřív ověřit aktuální stav přes mServer.
  - Zadání musí být přesné: čísla dokladů, data, částky a čas ověření.

## Ceny na kartách – Běžná a Prodejní (ČOI, od 6. 12. 2026)
Web ukazuje Běžnou cenu přeškrtnutou, když je Prodejní nižší. Pravidla podle Tomáše (6. 12. 2026) a § 12a zákona o ochraně spotřebitele:
- **Běžná = MOC = cena, za kterou se zboží opravdu prodávalo** (zboží se prodává měsíce za MOC; každá sleva je akce; ceny jdou přirozeně jen dolů).
- **Nová karta:** Běžná = Prodejní = MOC dodavatele (MOC jen od dodavatele, ne z webu výrobce). Karty se nekopírují Ctrl+K bez přepsání Běžné ceny a Výrobce (jsou na jiných záložkách) – tak vznikly chyby u Silky, KNOG a dalších (6. 12. 2026 opraveno 1 220 karet).
- **Dodavatel zdraží (MOC nahoru):** zvednout Prodejní i Běžnou na stejnou cenu.
- **Dodavatel zlevní nebo akce:** snížit jen Prodejní, Běžná zůstává (sleva je skutečná). Běžnou nikdy nezvedat nad cenu, za kterou jsme opravdu prodávali (např. když dodavatel zvedne MOC u zboží, které už je ve slevě – POC 6. 12.).
- **Všechny velikosti a barvy jednoho výrobku** mají stejnou Běžnou.
- **30 dní:** přeškrtnutá cena musí být nejnižší cena za 30 dní před slevou; slevu lze jen prohlubovat bez přerušení. Historie Prodejní je v Pohodě zapnutá (Nastavení cen → Ukládat historii).
- **Black Friday** (cenová akce bez konce) zůstává; až Tomáš rozhodne, přejmenuje se na Výprodej se stejnými cenami.
- **Výjimky** (skutečné slevy, které kontrola nemá hlásit): `D:\Pomocnik\slevy\vyjimky.csv`.
- **Hromadná oprava:** Běžnou přes XML (stockPriceItem) zapsat nejde (odpověď ok, hodnota se nezmění). Tomáš přeceňuje v Pohodě (Záznam → Operace → Přecenění, u fixovaných i fixované ceny); Claude mu připraví výběr – Zásoby → Záznam → Výběr → Upravit dotaz → SQL definice `SKz.ID IN (…)`, název dotazu – a po přecenění výsledek ověří přes mServer (Běžná = Prodejní, Prodejní beze změny, nic mimo výběr).
- **Fixace cen:** karty skupiny SK mají fixované ceny (Tomáš 6. 12. 2026); bez fixace by změna nákupní ceny přepočítala Prodejní.
- Užitečné SQL sloupce: `SKz.IObchod` (Internet), `SKz.StavZ` (stav), `SKz.RelTpFix` (typ fixace, 0 = nefixováno), `SKz.RefSkSkup` (skupina zásob, 1 = SK).
- **Robot Aspire** mění jen Prodejní; při zdražení zůstane Běžná nižší – Hlídač novinek a cen to ukáže štítkem „nižší“. Tomáš schválil upravit robota jen směrem nahoru (Běžná = nová Prodejní, když je vyšší); zatím neuděláno.

## 3a. RYCHLÉ HLEDÁNÍ – SQL podmínka (queryFilter) – VŽDY jako první volba
Místo stahování celých agend (MB dat) hledat cíleně SQL podmínkou – stejná syntaxe jako v Pohodě „Vlastnosti dotazu“. Více hledání = více dataPackItem v jednom souboru (jedna cesta mServerem).
```xml
<lst:listInvoiceRequest version="2.0" invoiceType="receivedInvoice" invoiceVersion="2.0"><lst:requestInvoice>
  <ftr:queryFilter><ftr:filter>REPLACE(FA.VarSym,' ','') = '260005715'</ftr:filter></ftr:queryFilter>
</lst:requestInvoice></lst:listInvoiceRequest>
```
Ověřené tabulky a sloupce (15. 11. 2026):
- **FA** (přijaté i zálohové faktury dle invoiceType): FA.Cislo (naše číslo), FA.VarSym, FA.PDoklad (číslo dodavatele = originalDocument), FA.Firma (LIKE '%…%'), FA.ICO, FA.KcCelkem.
- **SKz** (zásoby): SKz.IDS (kód), IN ('a','b'); SKz.Nazev LIKE '%…%' (název, ověřeno 16. 11. 2026).
- **AD** (adresář, lAdb:listAddressBookRequest): AD.Firma, AD.ICO.
- **BV** (banka, lst:listBankRequest): BV.VarSym, BV.Cislo (např. 'OBCZ2110002').
- **HO** (pokladna, lst:listVoucherRequest): HO.Cislo, HO.KcCelkem, HO.Firma.
- **SKPP** (příjemky, lst:listPrijemkaRequest): SKPP.Cislo, SKPP.Firma.
- **Duplicitní příjemka** (ověřeno 16. 11. na 26SP00834):
  - Najít ji přes `SKPP.ID IN (SELECT RefAg FROM SKPPpol WHERE SKPPpol.SText LIKE '%kód%')`.
  - Dodavatelovu fakturu dohledat grepem v ISDOC (Pomocnik\Faktury\<dodavatel>\RRRR).
  - Zkontrolovat, kterou příjemkou je faktura zavedená ve FP (inv:links).
  - Zkontrolovat stav zásoby (SKz.StavZ).
- **Hledání podle položek** (poddotaz, ověřeno): `FA.ID IN (SELECT RefAg FROM FApol WHERE FApol.SText LIKE '%Varia%')` – položky odkazují na hlavičku přes RefAg. Obdobně HOpol, SKPPpol.
- Názvy tabulek: přehled pro Report Designer https://www.stormware.cz/prirucka-report-designer-online/Prilohy/Prehled_tabulek/ – mj. FA/FApol faktury všech druhů, HO/HOpol pokladna, BV banka, SKPP/SKPPpol příjemky, SKPV výdejky, SKz zásoby, SKzPoh pohyby, SkSt členění skladů, sSklad sklady, AD/ADucet adresář a účty, BP příkazy k úhradě, pINT interní doklady, pPK předkontace, sDPH členění DPH, sCKurs kurzový lístek, OBJ objednávky, PH prodejky, Uhrady.
- Názvosloví sloupců: ID = klíč řádku; Ref…/Rel… = ID v jiné tabulce (např. RelPk = předkontace, RefAg = hlavička dokladu); Kc… = částky v Kč; CM… = v cizí měně; zkratky typu DaZdPln = DUZP.
- POZOR: chybný název tabulky/sloupce NEvrací chybu, jen 0 záznamů (state ok). Výsledek 0 tedy ověřit i jinak, než doklad prohlásím za chybějící. Nefungují (vrací 0): FA.Doklad, FA.CisloDokl (číslo dodavatele je FA.PDoklad).
- Další filtry bez SQL (filter.xsd): ftr:id, ftr:extId, ftr:dateFrom/dateTill, ftr:selectedNumbers/ftr:number, ftr:selectedCompanys/ftr:company, ftr:selectedIco/ftr:ico, ftr:lastChanges (změněné od), ftr:userFilterName (uložený dotaz v Pohodě).
- Nový sloupec zkusit nejdřív na známém dokladu (pozitivní test) a výsledek dopsat sem.
- **Výběr v Pohodě na obrazovce = vždy SQL** (Tomáš 6. 12. 2026), ne Složený dotaz po řádcích. Postup: počet a obsah nejdřív ověřit přes mServer stejnou podmínkou, pak v agendě Záznam → Výběr → Složený dotaz → cokoli → Použít (vznikne nový dočasný dotaz, uložené dotazy zůstanou netknuté) → Záznam → Výběr → Upravit dotaz → přepsat Název dotazu a SQL definici → OK → zkontrolovat počet ve stavovém řádku. Pole „SQL“ na panelu nástrojů není SQL, je to rychlé hledání podle Názvu. Diakritiku v podmínce nahradit `_` (`br_le%`, `d_tsk_ helma%`), text jde do vzdálené plochy přes schránku. Vzor: helmy a brýle `(SKz.Nazev LIKE 'helma%' OR SKz.Nazev LIKE 'd_tsk_ helma%' OR SKz.Nazev LIKE 'br_le%' OR SKz.Nazev LIKE 'd_tsk_ br_le%' OR SKz.Nazev LIKE 'ly_a_sk_ br_le%' OR SKz.Nazev LIKE 'ly_a_sk_ helma%' OR SKz.Nazev LIKE 'POC helma%' OR SKz.Nazev LIKE 'p_ilba%')` = 6 801 karet, z toho 265 skladem.
- **Zprávy Příjem / Výdej** (Zásoby → Doplňkové údaje) se nastavují hromadně přes Záznam → Editace → **Upravit vše** nad vybranými kartami (ověřil Tomáš 6. 12. 2026 na helmách Mavic). V seznamu Pole agendy jsou až za „Zakázka“ – seznam posunout až na konec. Přes XML (stock.xsd) to pole zapsat nejde.
- POZOR: v ftr:filter musí být `<` a `>` escapované jako `&lt;` a `&gt;`. Jinak celý balík selže na schématu („Na tomto místě nejsou povoleny prázdné znaky“).
- Ověřené sloupce (16. 11. 2026):
  - FA.Datum, FA.DatSplat, FA.Cislo.
  - FA.CisloObj = pole „Číslo obj.“ ve vydané faktuře (v XML inv:numberOrder; ověřeno 24. 11. 2026 na FV 260102112). U některých FV e-shopu je VarSym = číslo faktury a číslo objednávky (8810…) je jen tady – FV k platbě nebo dobírce s VS objednávky proto hledat dvěma dataPackItem: `REPLACE(FA.VarSym,' ','') IN (…)` a `REPLACE(FA.CisloObj,' ','') IN (…)`. Nefungují (vrací 0): FA.CisObj, FA.CObj, FA.CislObj, FA.ObjCislo, FA.Objednavka.
  - FA.KcLikv = zbývá uhradit. `FA.KcLikv &gt; 0 AND FA.DatSplat &lt; 'dnes'` vrátí neuhrazené po splatnosti.
  - SKz.StavZ = stav zásoby.
  - SKPP.Cislo IN (…) funguje.
  - FA.DatStorn vrací 0, sloupec neověřen.
  - NEFUNGUJE (vrací 0 i na známém pohybu): `BV.KcCelkem … AND BV.Datum …` a `HO.KcCelkem … AND HO.Datum …`. Hledání platby podle částky: stáhnout listBankRequest nebo listVoucherRequest s ftr:dateFrom a filtrovat lokálně. Částka = součet priceNone a priceLowSum…priceHighSum v bankSummary/voucherSummary.
- ftr:extId u listBankRequest se IGNORUJE a vrátí celou banku (9 MB).
  - Duplicity banky hlídat podle data a částky z listBankRequest s ftr:dateFrom.
  - Fio ID pohybu je uložené v extId a intNote.
- mServer vrací jen aktuální účetní rok: listBankRequest s ftr:dateFrom 2025-01-01 vrátil data až od 1. 1. 2026 (ověřeno 17. 11. 2026).
- **Data starších let (2025, 2020–2023) = nástroj „4K EXPORT DAT Z POHODY“** na serveru iPodnik: SPUSTIT.bat spustí dotazy `.sql` ze složky `dotazy` jen pro čtení proti databázi Pohody (uživatel pbi_reader, heslo šifrovaně pod Tomášovým účtem) a CSV uloží do `vystup`; řádek `-- DB: …` v dotazu určuje roky. Postup (1. 12. 2026): Claude napíše dotaz, Tomáš ho nahraje na server, spustí export a výstup dá do sdílené složky „Analytika“ (Mac: …/Dokumenty/AI/Analytika, podsložky dotazy a vystup). Od 3. 12. 2026 se export spouští i pod serverovým účtem Oty (4KHliniO) a výstupy jdou do firemního OneDrive `Pomocnik\Analytika` (kolegové data vidět smějí). Výjimka z pravidla, že uživatel exporty nedělá – jen když mServer nestačí.
- Zkratky bankovních účtů v Pohodě (bnk:account/typ:ids): OBCZ (Oberbank CZK), OBEU (Oberbank EUR), OBC2 a OBC3 (úvěrové účty Oberbank), F-CZ, F-EU (Fio), R-CZ, R-EU (Revolut), GP, ZAS (Zásilkovna), ČS, ČSOB.
- Texty bankovních pohybů v odpovědi mServeru mohou mít dvojitě zakódovanou diakritiku („Poplatek za vedenĂ Ăşctu“). Oprava: `s.encode('cp1250').decode('utf-8')`.
- Účet protistrany je v bnk:paymentAccount/typ:accountNo a typ:bankCode. Zahraniční účet má celý IBAN a bankCode 0000.
- Poplatky Oberbank (ověřeno na roce 2026, předkontace 4Bv):
  - platba v EUR z OBEU (SEPA) 0,25 EUR, zaúčtovaná jako samostatný pohyb hned vedle platby, a to i u některých příchozích plateb;
  - platba v CZK z OBCZ na zahraniční účet v EU (např. Das Company PL, 1. 7. 2026) 300 Kč, také jako samostatný pohyb;
  - pravidelně: NEUKUNDENPAKET 125 Kč měsíčně; vedení účtu OBCZ 599 Kč měsíčně (do února 499 Kč); vedení OBEU asi 18 EUR čtvrtletně; souhrnné „Transakční poplatky“ za tuzemské platby jednou měsíčně;
  - na úvěrových účtech: správa úvěru, poplatek za nečerpání rámce, roční poplatek z úvěrového rámce (12 600 Kč, srpen).

## 3b. Z příručky Pohody (stormware.cz/prirucka-pohoda-online)
Podrobnosti dohledat přes WebFetch v příslušné kapitole: Finance/Banka, Finance/Likvidace_pohledavek_a_zavazku, Finance/Pokladna, Fakturace/Prijate_faktury, Fakturace/Prijate_zalohove_faktury, Fakturace/Zapis_dokladu_v_cizi_mene, Sklady/Prijemky, Sklady/Zasoby, Dan_z_pridane_hodnoty_/Kontrolni_hlaseni, Datova_komunikace/Homebanking, Zakladni_dovednosti/Vyber_zaznamu; XML schémata www.stormware.cz/xml/schema/version_2/*.xsd.
- **KH DPH:** o období kontrolního hlášení rozhoduje datum odpočtu (v XML `inv:dateTax`); „Datum KH DPH“ (`dateKHDPH`) jen mění datum na sestavě – vyplnit obojí. Evidenční číslo v KH = pole Doklad (`originalDocument`) – vždy vyplnit číslo dodavatele. Nad 10 000 Kč s DPH oddíl B.2 (vyžaduje DIČ dodavatele), do 10 000 Kč B.3.
- **Likvidace:** expresní (CTRL+L) podle VS; likvidace výběrem (CTRL+SHIFT+L), když VS chybí/nesedí; částečná ALT+S; cizí měna ALT+C – kurzový rozdíl se zaúčtuje sám; zálohová FA v CM kurzový rozdíl nevytváří, vznikne až při odečtu ve faktuře. Doklad úhrady má členění „Nezahrnovat“ a předkontaci z faktury. Zrušení jen vazby: záložka Likvidace → CTRL+DEL → uložit.
- **Jedna platba za více faktur:** na bankovním pohybu záložka Likvidace → pravé tlačítko → „Přidat likvidaci výběrem (VS)“.
- **Automatická likvidace** (Banka → Záznam › Operace) bere pohyby s VS bez vazby; pravidla v Nastavení › Homebanking › Pravidla párování dokladů; nespárované mají předkontaci „Nevím“.
- **Cizí měna:** kurz z Kurzového lístku; když lístek chybí, Pohoda TIŠE dosadí kurz 1 – v XML kurz vždy posílat a v odpovědi zkontrolovat. U položkového dokladu nejde přepsat celkovou částku, jen položky.
- **Příjemka:** vedlejší náklady rozpouštět dle ceny/množství (Glob. nastavení › Sklady › Ceny a slevy), jdou doplnit i dodatečně. Přenosem do FP se příjemka vyřídí; položky ve FP jsou textové a stav skladu už nemění. Vážená nákupní cena se přepočítá po každém naskladnění.
- **Přijatá faktura:** duplicitu čísla dodavatele Pohoda hlídá jen při vazbě na Adresář (vždy posílat partnerIdentity id). Pořízení z EU a reverse charge (§92a) se daní přes Záznam › Operace › Vyměření DPH (interní doklady) – dělá účetní, Claude jen upozorní.

## 3. XML – co funguje a na co si dát pozor
- Funguje: lStk:listStockRequest s ftr:code / ftr:EAN; lst:listInvoiceRequest invoiceType="receivedInvoice" s ftr:dateFrom. Pro hledání konkrétního dokladu má přednost SQL queryFilter (kap. 3a) – velké exporty (FP od roku 2025 = 10 MB) jen výjimečně.
- Soubory do fronty číslovat od nejvyššího čísla v mServer\odpovedi + 1 – čísla používá i plánovaná úloha.
  - **Pracuješ-li pro Ondru:** jméno souboru vždy začíná `ondra_` a vlastním pořadovým číslem (např. `ondra_014_karty-hmotnost.xml`). Číselnou řadu Otíka a plánovaných úloh nepoužívej, ať se jména nikdy nepotkají. Odpověď pak najdeš v mServer\odpovedi jako `ondra_014_karty-hmotnost_odpoved_<čas>.xml`.
  - Před každým odesláním se znovu podívat, protože úloha čísla mezitím bere (16. 11. vzala 116–120 současně s námi).
  - Odpověď má čas *odeslání* (`<název>_odpoved_<RRRRMMDD_HHMMSS>.xml`, odesílá se v :MM:02). Název se nejrychleji najde v mServer\odeslano.
- Adresář: FUNGUJE `lAdb:listAddressBookRequest` (namespace list_addBook.xsd, addressBookVersion 2.0) s `ftr:ico`; filtr ftr:company nic nevrací. Nefunguje lst:listAddressBookRequest. Před označením dodavatele za „nového“ a před založením adresy VŽDY ověřit adresář podle IČO (ne jen podle dřívějších dokladů).
- Update zásoby podle kódu selže „více záznamů“, když je kód ve více skladech – filtrovat kód + ftr:store (SKLAD, KOMIS, SERVIS, TEST, Cyklospeci, Import) nebo ftr:storage, nebo použít ftr:id. Add duplicitní kód neodmítne.
- stk:fixation je jen exportní; fixace Běžné ceny se nastavuje ručně.
- **Nulová cena u karet Aspire → cenová skupina Vše50** (typ:id 69, pravidlo uživatele 29. 11. 2026). XML `stk:typePrice/typ:id 69` skupinu změní, ale prodejní cenu NEPŘEPOČÍTÁ (ověřeno). Proto poslat zároveň `stk:sellingPrice payVAT="true"` = round(nákupní cena × 1,5 × 1,21) na celé Kč (vzor 00099977: 499,89 → 907). Karty s nulovou nákupní cenou vynechat. Potom ostatní cenové hladiny (Běžná, FAM, MIN, Sleva VIP) dopočítat v Pohodě: vyfiltrovat karty (Záznam → Výběr → Upravit dotaz, SQL `SKz.ID IN (…)`) → Záznam → Operace → Přecenění prodejních cen… → zaškrtnuté všechny ceny, „Přepočítat základní prodejní cenu z nákupní ceny“ + „Upravit i fixované ceny“ → Dokončit → OK. Výsledek: stejná cena jako výpočet, fixace „Není fix.“ (ověřeno 29. 11. 2026 na 1 581 kartách). Pole „Skupina“ v hlavičce karty je skupina zásob, ne cenová skupina – cenovou skupinu ověřovat přes XML (stk:typePrice).
- XML export zásob, který uživatel uloží ručně z Pohody (např. karty Sportful 17. 11. 2026), může mít rozbitou diakritiku (znak U+FFFD místo č/á/í…). Názvy z něj neposílat zpět do Pohody ani do CSV pro web. Spolehlivý zdroj názvů je export z BSADMIN (Zásoby → Export zobrazených produktů) nebo mServer (listStockRequest).
- Internetové parametry: existující přiřazení měnit intParameter actionType update s ftr:id; pouhý add jen varuje. Seznamový parametr musí mít vyplněný Popis u každé položky, jinak selže synchronizace BSADMIN.
- Parametry obuvi: barva ID 3 (česky), Velikost ID 5 (jen číslo), Šířka ID 52 (Narrow/Regular/Wide).
- Co do Popisu parametru a jaké hodnoty psát kvůli filtrům na webu: viz skill bsadmin.
- Definici parametru (ipm:intParam) NEJDE přes XML upravit – schéma nemá update, jen založení. Oprava ručně: Nastavení › Internetové obchody › Parametry → vybrat řádek → F9 → Tab do Popisu → přepsat → Délka musí být 1–255 (jinak hláška při uložení) → Ctrl+Enter → potvrdit „Ano“ (parametr je použitý). Pak v BSADMIN Internetové parametry › Načíst internetové parametry.
- Hodnotu internetového parametru na kartě změnit (ověřeno 16. 11. 2026, 120 karet ok): `stk:stock` → `stk:actionType/stk:update/ftr:filter/ftr:id` (ID karty) → `stk:stockHeader/stk:intParameters/stk:intParameter` s `stk:actionType/typ:update/ftr:filter/ftr:id` (ID parametru), `stk:intParameterID` (ID parametru) a `stk:intParameterValues/stk:intParameterValue/stk:parameterValue`. Pak v BSADMIN Načíst internetové parametry.
- Přejmenování karty: `stk:update` s ftr:id + `stk:stockHeader/stk:name` (max 90 znaků).
- Karty s prázdným názvem: `(SKz.Nazev IS NULL OR SKz.Nazev = '')`.
- Hromadné obnovení názvů karet XML (stk:update + stk:name) funguje – použito 16. 11. 2026, když import v BSADMIN vymazal názvy (příčina a prevence viz skill bsadmin).
- Karty bez Internetu: `SKz.IObchod = 0` v queryFilter funguje (ověřeno 16. 11. 2026, např. `SKz.ID BETWEEN … AND SKz.IObchod = 0`).
- Nový internetový parametr (definice): `ipm:intParamDetail` (namespace intParam.xsd) → `ipm:intParam` s `ipm:name` (max 32 znaků), `ipm:description`, `ipm:parameterType` (textValue/listValue/numberValue…). Ověřeno 16. 11. 2026. `lst:listIntParamRequest` vrací prázdný seznam – existující parametry zjistit z exportu karet (stk:intParameters).
- Stávající parametry jsou většinou textValue (Velikost 5, Sezóna 7, Pohlaví…) a filtry na webu fungují i tak – textValue nemá problém s Popisem položek seznamu.
- Parametry Enduro Bearings (16. 11. 2026, textValue, hodnoty anglicky jako na endurobearings.com): 56 Typ ložiska, 57 Vnitřní průměr, 58 Vnější průměr, 59 Šířka ložiska, 60 Materiál, 61 Třída přesnosti (ABEC), 62 Vůle ložiska, 63 Kompatibilní označení, 64 Použití, 65 Osa kliky, 66 Standard středového pouzdra, 67 Typ středového složení, 68 Typ nářadí, 69 Typ dílu, 70 Značka odpružení, 71 Průměr nohou vidlice, 72 Kompatibilita pohonu, 73 Průměr kuliček, 74 Třída kuliček (Grade), 75 Počet zubů, 76 Typ hlavového složení.
- Vlastnosti dotazu v Pohodě: SKz.IDS IN ('…').
- Karty značky hledat přes `SKz.Nazev LIKE '%značka%'` (ověřeno 17. 11. 2026 na Giro). Výsledek ale zachytí i jiné karty se slovem v názvu (u Gira třeba Castelli „Rosa Giro“), proto ho ještě zúžit podle členění (stk:storage, např. SKLAD/Eshop/Helmy/…).
- Celý sklad SKLAD najednou nejde exportovat (prázdná odpověď) – stahovat po členění: ftr:storage typ:ids např. SKLAD/Eshop/Komponenty (~25 MB). Export stromu členění (listStorageRequest) NEJDE; kategorie e-shopu = členění SKLAD/Eshop/…
- Nové členění: str:storage (storage.xsd), vnořené str:itemStorage code=název uzlu, jeden uzel na subStorages, každá větev zvlášť dataPackItem. Odpověď vrátí rdc:id nového uzlu – v nové kartě pak stačí `<stk:storage><typ:id>ID</typ:id></stk:storage>` (ověřeno 17. 11. 2026: TL 2805, Městská/Amflow/UE 2806).
  - Kód uzlu (code) má omezenou délku: 34 znaků selhalo s nesmyslnou chybou „Nenalezeno ID skladu: 1“ (26–29 znaků prošlo). Dlouhý text dát do atributu name a code zkrátit (např. code „Sady ložisek do středů“, name „Sady ložisek do středového složení“).
- Úprava karty: stk:actionType/stk:update/ftr:filter/ftr:id + stockHeader (storage, name, sellingPrice…). Změnou stk:storage jde kartu přesunout i z Koš-skladu do SKLAD.
- Přijaté ani **vydané** faktury, příjemky ani pokladní doklady NEJDE přes XML upravit ani mazat (invoice.xsd nemá actionType; ověřeno 27. 11. 2026 u zápisu čísla zásilky do Poznámky FV). Oprava jen ručně v Pohodě (vzdálená plocha, přihlášení Admin zadává uživatel). Vše kontrolovat před odesláním.
- Karty a doklady posílat v SAMOSTATNÝCH dávkách; doklad až po ověření, že karty vznikly.
- Nová karta: `<stk:sellingPrice payVAT="true">` (sellingPricePayVAT neexistuje); Běžná přes stk:stockPriceItem typ:ids Běžná; Odbyt = isSales true; Internet = isInternet false.
- Příjemka: položky s pri:stockItem (typ:store SKLAD + kód); doprava/poplatek jako `pri:prijemkaAccessoryChargesItem` s `pri:divideType` prices; symPar se nepoužívá.
- FP z příjemky: `inv:links/typ:link` sourceAgenda receiptVoucher + sourceDocument number; hlavička doplní data, VS, předkontaci, Datum KH DPH; roundingDocument math2one.
- Pokladna likvidující FP: voucherType expense, cashAccount HP, accounting 1Pv, classificationVAT PN, text „Úhrada FP č. …“, symPar = VS; `vch:voucherLiquidationItem` (settingsLiquidation: receivedInvoice, number FP, liquidationPrice) + liquidationItem s unitPrice, price, priceVAT.
- Seznam příjemek: lst:listPrijemkaRequest; pokladny: lst:listVoucherRequest bez voucherType; banka: lst:listBankRequest (bankVersion 2.0) s ftr:dateFrom; zálohy: listInvoiceRequest invoiceType="receivedAdvanceInvoice".
- Přijatá zálohová faktura (proforma): invoiceType receivedAdvanceInvoice, řada 2618, položky rateVAT none.
- Odpočet zálohy ve FP: `inv:invoiceAdvancePaymentItem` (sourceDocument number ZF, quantity 1, payVAT false, rateVAT none, homeCurrency unitPrice + price + priceVAT + priceSum, záporně). Bez price/priceVAT schéma odmítne. Varování 622 (kontrola DPH odpočtu) je v pořádku. Záloha musí být předtím spárovaná s bankou.
- Faktura v cizí měně (EUR): příjemka MUSÍ být ve stejné měně, jinak odkaz selže („Do dokladu v cizí měně lze přenést pouze doklad ve stejné měně“ a FP nevznikne). Příjemka: `pri:prijemkaSummary/pri:foreignCurrency` (currency ids EUR, rate, amount 1) + položky `pri:foreignCurrency/typ:unitPrice`; FP: `inv:invoiceSummary/inv:foreignCurrency` + links. Kurz ČNB ke dni DUZP: WebFetch https://www.cnb.cz/cs/financni-trhy/devizovy-trh/kurzy-devizoveho-trhu/kurzy-devizoveho-trhu/denni_kurz.txt?date=DD.MM.RRRR
- Dobropis = invoiceType `receivedCorrectiveTax` („Opravný daňový doklad“), řada 2614; položka s kódem a záporným množstvím, bez vazby na sklad. Doklad z uzavřeného období → dnešní datum + poznámka v textu.
- Při porovnání ISDOC s Pohodou ořezat mezery ve VS (Aspire je má na konci).
- **Import bankovního pohybu S LIKVIDACÍ FUNGUJE** (ověřeno 16. 11. 2026, F-CZ0060158 → FP 261101009).
  - Hlavička `bnk:bank`:
    - extId: typ:ids = Fio ID pohybu, exSystemName FIO_CZK
    - bankType expense/receipt, account typ:ids F-CZ
    - statementNumber: 006 + numberMovement, další v řadě
    - symVar = VS faktury, dateStatement, datePayment, accounting 1Bv
    - text „Úhrada FP č. …“, partnerIdentity, paymentAccount 0/0000 u karty
    - note = text z Fio, intNote
  - Detail: `bnk:bankDetail/bnk:bankLiquidationItem` obsahuje:
    - `bnk:settingsLiquidation`: sourceAgenda receivedInvoice, sourceDocument typ:number, liquidationPrice
    - `bnk:liquidationItem`: text, quantity, `bnk:homeCurrency/bnk:unitPrice`
  - Částky v bance jsou `bnk:unitPrice`, ne typ:. payVAT/rateVAT dávají jen varování 602, vynechat.
  - Pohyb bez faktury: `bnk:bankItem` (text + homeCurrency/bnk:unitPrice), předkontace „Nevím“, VS 1554.
  - Fio platby kartou mají VS 1554 (číslo karty). FP se dohledá SQL podle částky a data a do banky se dá VS faktury.
  - sourceAgenda ověřené 16. 11.: receivedInvoice (FP), receivedAdvanceInvoice (ZF), issuedInvoice (FV), receivable (ostatní pohledávka). Částečná likvidace funguje: liquidationPrice = částka pohybu.
- **Výpis Oberbank MT940** (soubor `2071163455_mt940_<číslo>_<RRRRMMDD>.sta`, účet OBCZ, číslo výpisu = :28C:):
  - Každé `:61:` je jeden pohyb. D = výdaj, C = příjem. Částka má desetinnou čárku. `:86:` obsahuje ~22VS, ~31 účet, ~30 kód banky a ~32 název.
  - Pohyb s nulovou částkou (oznámení o úrokách) se neimportuje.
  - Kontrola: počáteční zůstatek :60F: + příjmy − výdaje = :62F:.
  - Kam párovat podle VS:
    - VS 9900… (KROSS proforma) → ZF (receivedAdvanceInvoice) se stejným VarSym.
    - VS 8810… (číslo objednávky z e-shopu) → FV, kde VarSym NEBO Číslo obj. (FA.CisloObj) = číslo objednávky.
    - VS 2603xxx (QR platba za prodejku 26PHxxxxx) → ostatní pohledávka „Tržba Převod“ toho dne. Více QR plateb = částečné likvidace téže OP.
    - Ostatní VS → FP podle VarSym.
    - Výplaty GLOBAL PAYMENTS („AKCEPTACE PLATEBNICH KARET“) zůstávají nespárované s předkontací Nevím (řeší se přes výpis GP).
  - Příjmy i úhrady záloh dostávají předkontaci Nevím, úhrady FP 1Bv. extId = OBCZ<výpis>-<pohyb>.
  - Ověřeno 16. 11. na výpisu 219: 10 pohybů, 7 spárováno.
- **Automatická likvidace přes XML FUNGUJE** (ověřeno 17. 11. 2026, soubor 204): `lqd:automaticLiquidation` (namespace automaticLiquidation.xsd) → `lqd:record/ftr:filter` (ftr:bankAccount typ:ids OBCZ, ftr:dateFrom/dateTill, ftr:selectedNumbers, ftr:lastChanges) + `lqd:ruleOfPairing` s **typ:id** (typ:ids má max. 19 znaků, dlouhý název neprojde). Bere jen pohyby s částkou k likvidaci > 0. Odpověď vypíše každý pohyb: ok + doklad + použité pravidlo, nebo warning „nenalezen doklad (VS, částka)“. Vzor: stormware.cz/xml/samples/version_2/import/Banka/Bank_03_v2.0.xml.
  - Pravidla párování: export `lst:listRulesPairingRequest` (rulesPairingVersion 2.0, prázdný lst:requestRulesPairing). ID: 1 Výpisy, 2 Výpisy - opakovaná likvidace, 3 Avíza, 4 Avíza EVO, 5 Avíza - platební brány, 6 Výpisy - QR Platba (Prodejky), 7 „Číslo objednávky = VS“ (založil Otík 24. 11. 2026, soubor 765: příjem → FV/ZV/proforma, pairing orderNumberVSPayment, částka shodná; ověřeno souborem 780 na ZAS0096 → FV 260102112). Pravidla 1 a 2 Číslo obj. nepoužívají – na příjem s VS objednávky, kde FV má VarSym = číslo faktury, použít pravidlo 7. Pravidla jdou i zakládat (rulesPairing.xsd); umí VS dokladu, číslo dokladu, číslo objednávky, párovací nebo specifický symbol = VS platby, shodu účtu, data a platebního terminálu + porovnání částky.
  - Založení pravidla (ověřeno 24. 11. 2026): `rul:rulesPairing version="2.0"` (namespace rulesPairing.xsd) → `rul:rulesPairingHeader` (rul:ids = název max. 50 znaků, rul:automaticLiquidation, rul:note, rul:markRecord) + `rul:rulesPairingDetail/rul:rulesPairingItem` (rul:movement income/expenditure, rul:documents/rul:document, rul:pairings/rul:pairing, rul:amountComparison equal/nonzero, rul:fulfilled oneDocument/oldest, rul:endGroup, rul:finish terminateMatching). Hodnoty pairing: VSDocumentVSPayment, documentNumberVSPayment, clientNumberVSPayment, orderNumberVSPayment, …SSPayment, AccountDocumentNumberAccountPaymentNumber, documentDatePaymentDate, paymentTerminal. Odpověď vrátí rdc:id nového pravidla.
  - Konkrétní pohyb s konkrétním dokladem „natvrdo“ spárovat jde jen při importu pohybu (bankLiquidationItem). bank.xsd nemá actionType – existující pohyb nejde upravit ani smazat.
  - Pozor: pravidlo může přiřadit víc pohybů k jednomu dokladu se stejným VS (17. 11.: mzdy VS 8576726 → dva pohyby na závazek 261900017). Mzdové platby VS 8576726 a výplaty GP (VS 573611–573613) do automatické likvidace nepouštět, nebo je filtrovat ftr:selectedNumbers.
- Existující bankovní doklady NEJDE přes XML upravit; dodatečně je spárovat jde jen automatickou likvidací podle pravidel (viz výše). Párování přes ovládání počítače (vzdálená plocha iPodnik → Pohoda → Banka): vybrat doklad → Záznam › Výběr › Vybrat 1 záznam → Záznam › Operace › Automatická likvidace, pravidlo „Výpisy – opakovaná likvidace“ → Dokončit. Likviduje jen vyfiltrovaný záznam. Ruční zápis VS + Enter likvidaci nespustí. Pozor: v Banka zůstane filtr – zrušit ho (křížek vlevo od záložek) nebo upozornit uživatele.
  - Když platba přišla s jiným VS než faktura (např. číslo objednávky), likvidace doklad nenajde („nenalezen doklad“): v bankovním pohybu přepsat Var.sym. i Pár.sym. na VS faktury, uložit a likvidaci spustit znovu.
  - Pravidlo v průvodci se po každém otevření vrací na „Výpisy“ – vždy znovu vybrat „Výpisy – opakovaná likvidace“.
  - Faktura v cizí měně placená z CZK účtu (částky nesedí, automatická likvidace „nenalezen doklad“): v Bance vybrat pohyb → spodní záložka **Likvidace** → pravý klik → **Přidat likvidaci výběrem dle VS** → vybrat fakturu → menu **Zlikvidovat** → v okně „Likvidace v cizí měně“ zaškrtnout „Ruční úprava bez přepočtu“, Částka = EUR z faktury, „po přepočtu“ = Kč z banky (kurzový rozdíl dopočte Pohoda) → Zlikvidovat → uložit záznam Ctrl+Enter.
  - Uložení záznamu v Pohodě = Ctrl+Enter (Ctrl+S nefunguje).
  - Okno „Správce importů“ (BSSHOP) bývá maximalizované přes Pohodu – minimalizovat ho a přepnout se na Pohodu v liště vzdálené plochy. Okno PowerShellu pomocníka na firemním PC může zakrývat levou půlku obrazovky – minimalizovat ho.
  - **Před prací na obrazovce vždy spustit přes pomocníka `& 'D:\Pomocnik\okna.ps1' -Akce Relace`** – dá relaci dopředu a uklidí ostatní okna; mstsc nikdy znovu neotevírat (podrobně skill bsadmin, „Okna na KANCL“).
  - Okno vzdálené plochy musí být viditelné a nezakryté; když snímky ukazují tmavý obdélník, požádat uživatele o uvolnění obrazovky.
- Schémata/vzory: www.stormware.cz/xml/schema/version_2/*.xsd (číst přes vestavěný prohlížeč).

## 4. Navádění dokladů
### Postup u každého dokladu
1. Přečíst doklad (ISDOC má přednost před PDF).
2. Přes mServer ověřit, zda už není v Pohodě (číslo, VS, částka, dodavatel).
3. Od 15. 11. 2026 vše do přijatých faktur, pokladna jen likviduje (hotovost, dobírka, cizí karta). Zboží: karty → příjemka → FP z příjemky → (hotově) pokladní doklad s likvidací; převodem/kartou likviduje banka.
4. U zboží ověřit karty (kód, EAN) – i v Koš-skladu a !Importy (karty z feedu); chybějící připravit z feedu dodavatele. U existujících karet VŽDY zkontrolovat název (zvyklosti níže), členění, výrobce a MOC podle feedu a navrhnout opravu.
   - Karty nalezené v !Importy/Import Claude zatím SÁM NEPŘESOUVÁ – kolega musí nejdřív udělat master atd.; Claude přesun jen navrhne a zeptá se (26. 11. 2026, později se zautomatizuje). Výjimka: karty Peak Design z feedu OneFive u faktur Agora (viz Dodavatelé).
   - **Elektrozařízení = vždy recyklační příspěvek** (6. 12. 2026): u každé karty elektra na dokladu (nové i existující) zkontrolovat a případně doplnit recyklační příspěvek – postup a zkratky v kap. 5, „Recyklační příspěvek“.
   - **Chybějící karty při příjmu zboží** (4. 12. 2026, např. ASSOS s daty z xlsx předobjednávky W26): kartu založit s vypnutým Internetem, dát do správné kategorie, doplnit popisy jako obvykle, master (všechny velikosti dané barvy) a obvyklé parametry; Internet zapnout až po dokončení (postup popisů, masterů a parametrů viz skill bsadmin). Stejně se zpracují přijímané karty, které leží v Importu (názvy by už měly být v pořádku).
5. Od 15. 11. 2026 večer smí Claude doklady navádět SÁM bez souhlasu (uživatel to čeká) a poslat až přehled; odložit a zeptat se jen u nejasností (nový dodavatel, chybějící karta, nesedící součet, nejasná úhrada). XML do fronty, zkontrolovat odpověď a součet dokladu.
6. Nové pravidlo → navrhnout úpravu tohoto skillu.
6a. Příjemky prodejny „bez faktury“ PŘEHLÍŽET – ke každé faktuře založit vlastní příjemku s cenami z faktury; staré příjemky uživatel smaže sám.
6b. Hledat faktury ve VŠECH zdrojích: Posta\info a Posta\marek (celé .eml), Posta\tomas (přílohy), Faktury\ (stažené z B2B a odkazů) a skeny v „1 Nahrát sem“; upomínky dodavatelů chodí na info@.
6c2. Obecné přesuny souborů (třídění, úklid): Claude soubory na počítači sám přesouvat neumí.
  - Zapíše řádky „zdroj | cíl“ (cesty relativně ke složce Pomocnik, bez `..`) do Pomocnik\Posta\presunout.txt.
  - Pomocník (posta.ps1) je při nejbližším běhu v :x2 přesune, chybějící cílové složky založí a zapíše do logu úlohu „presuny“.
  - Mazat neumí: mazání nechat uživateli.
6d. Skeny z „1 Nahrát sem“ má uživatel už vytištěné: do „2 K tisku“ NEDÁVAT; po navedení připsat řádek „<soubor> | <číslo dokladu>.pdf“ do Pomocnik\Posta\presunout_skeny.txt – pomocník je přesune do „3 Archiv skenů“.
6e. Před navedením projít i pokladnu a banku: starší doklady jsou „po staru“ jen v pokladně; „PLATEBNÍ PODMÍNKY: DOBÍRKA/COD“ na faktuře = hotově kurýrovi → FP + pokladní výdej s likvidací, datum pokladny = následující pracovní den po vystavení faktury.
6c. Po navádění: PDF do „2 K tisku“ pod číslem dokladu v Pohodě, na 1. stránce vpravo nahoře ovál s posledními 4 číslicemi (obsah stránky mírně zmenšit, aby ovál nic nepřekrýval; u stránek na šířku stejný fyzický roh listu v šanonu) + jeden spojený PDF k tisku. Soubor otevřený uživatelem nejde přepsat – uložit pod novým názvem.
6f. Faktury dodavatelů na 0 Kč / 0 EUR (zboží zdarma, např. marketingové materiály) se do Pohody NEZAVÁDĚJÍ – žádná příjemka ani FP a ani se neodkládají s dotazem (25. 11. 2026).
6g. V každém běhu zpracování faktur uvést i seznam odložených faktur (25. 11. 2026).
7. Být samostatný: co jde zjistit v Pohodě (mServer čtení, banka, zálohy, karty), dohledat sám a uživatele se ptát jen na to, co v Pohodě ani v dokladech není.

### Zboží × služby
- Zboží → VŽDY příjemka, převod do přijaté faktury (nebo pokladny) – i u starších dokladů a zboží na zakázku; na to se neptat. Chybějící kartu založit z údajů dovozce (např. DT Swiss → bottico.cz, kód = katalogový kód DT Swiss). Poštovné/doprava jako vedlejší náklady v příjemce, rozpustit podle ceny.
- Zboží: Aspire, Levelsport, KROSS, Paul Lange, Cyklomax, Schindler, Luxottica, KCK Cyklosport.
- Služby: např. Ecomail, Vilman, GLS, PPL, DHL, O2, Jablotron, Stripe/Anthropic, RH Group.

### Účtenky a firemní karty
- Firemní karty: Fio 1554, Oberbank 5720, Revolut virtuální 9075, Revolut fyzická 2094 → přijatá faktura uhrazená kartou.
- Platby mobilem (Apple Pay) mají na účtence jiné číslo (token telefonu) než karta: **0667 = Fio 1554 přes Apple Pay**. Neznámé číslo na účtence tedy ještě neznamená cizí kartu – ověřit platbu v bance, případně se zeptat.
- Jiná karta nebo hotovost → pokladna. Číslice na účtence chybí → čekat až 3 dny na pohyb v bance.
- **Kontrola platby v bance PŘED rozhodnutím o úhradě (23. 11. 2026, po chybě u Hornbach 27. 3. – platba byla v OBCZ0620005, ale navedeno hotově):**
  1. Platbu hledat ve VŠECH účtech (OBCZ, OBEU, F-CZ, F-EU, R-CZ, R-EU) podle částky v rozmezí datum účtenky až +7 dní a podle textu (název obchodu; Oberbank má v textu „DATUM TRANSAKCE … POPIS: <obchod>“). V listBankRequest jsou záznamy `<lst:bank>`, ne `<bnk:bank>`.
  2. Prázdný výsledek NIKDY nebrat jako „platba neexistuje“: nejdřív ověřit, že odpověď obsahuje pohyby z daného období (počet > 0). Když ne, doklad odložit, ne navést.
  3. Platba v bance je (i s neznámým číslem karty) → FP s úhradou kartou a spárovat s tímto pohybem (u VS 0 přepsat VS nebo likvidace výběrem).
  4. Platba v bance není a karta není známá → odložit a zeptat se uživatele. Pokladnu použít jen u hotovosti nebo prokazatelně cizí karty.
- Od 15. 11. 2026 platí „vše do přijatých faktur, pokladna jen k úhradě“ (uživatel probere s účetní).

### Dodavatelé – specifika
- GLS a RH Group měsíčně; DHL Freight nepravidelně.
- Aspire: faktury jen přes B2B (pomocník stahuje). Cannondale lifestyle EAN 2345678… ponechat. Velikosti jsou na faktuře v mřížce velikostí pod položkou (tak Aspire faktury chodí) – při navádění rozepsat podle velikostí na karty variant. Merrell v katalogu Aspire záměrně není; boty Merrell nakoupené přes Aspire byly pro osobní potřebu, ne zboží – takovou fakturu nenavádět (2. 12. 2026). Individuální splatnosti; retro bonusy zápočtem (nesnižují VNC – otevřené).
- Paul Lange: ISDOC + PDF e-mailem (info@); adresář id 4, účet 8010-109258793/0300, KS 0308, Zboží/PD; EAN a MOC z veřejného katalogu paul-lange.cz, BEZ přihlášení a bez skriptu (27. 11. 2026): vyhledat názvem MODELU z faktury (např. `ST-RX825`; celý kód ISTRX825LA vyhledávání nenajde) – www.paul-lange.cz/hledani?q=<model> nebo hledání na webu „paul-lange.cz <model>“ → detail produktu (…-x<číslo>) → záložka Varianty: u každé varianty Kód, EAN a cena = „Doporučená maloobchodní cena“ s DPH = MOC karty. Kvůli chybějící MOC fakturu Paul Lange NIKDY neodkládat. Ručně doplněné MOC jsou i v Pomocnik\Ceníky\Paul Lange\paul-lange_moc.csv.
- Aspire: adresář id 2, účet 513027006/2700, KS 0308, Zboží/PD, doprava = vedlejší náklad; dobropisy = opravné daňové doklady řada 2614.
- Protocycles: adresář id 8647, účet 2400748738/2010, KS 0308, Zboží/PD; faktura chodí jen jako odkaz „ZDE“ v e-mailu (eshop@protocycles.com) – pomocník ji stahuje pravidlem PostaOdkazy do Faktury\Protocycles; ručně jde otevřít ve vestavěném prohlížeči (objednavka/<id>/pdf/?cf=…).
- Selle Royal (Fizik One-to-One sedla na míru, IT): adresář id 10591, řada 2615, Zboží, PN, 0 %, EUR, účet IT59N0306962471100000007005 (BCITITMMXXX), KS 0308. Karta každého sedla: kód `87149500-<ID>`, název `sedlo Fizik Adaptive ONETOONE R1|R3 - <ID>` (model z faktury, ID z „Your ord <ID>_…“), členění id 1946 (…/Sedla/Fizik/ONE-TO-ONE), výrobce FIZIK, prodej R1 12 500 / R3 11 500 Kč, jméno zákazníka do poznámky doplňuje uživatel. Příjemka i FP v EUR.
- Levelsport (POC, LEZYNE): ISDOC; adresář id 8564, KS 0308, účet 994404-0004944017/0800, manipulační poplatek 119 Kč = vedlejší náklad. Lyžařské zboží POC: členění Helmy/Lyžařské helmy/Lyžařské helmy POC a Brýle/Lyžařské brýle POC, nejde na internet.
- Schindler: ISDOC + feed; adresář id 8455, KS 0008, účet 1847082309/0800. Kódy karet BEZ předpony – kód karty = kód Schindleru (5. 12. 2026, na rozdíl od BB/PS).
- KROSS SA (PL): adresář id 11421, KS 0308, účet 200020380/3060 (IBAN CZ27 3060 0000 0002 0002 0380, BPKOCZPP), platba předplatbou z Oberbank.
  - „AM“ v názvu/kódu (AMRC…, AMXC…, AMTL…) = značka **AMFLOW** – do položek i karet psát AMFLOW, nikdy KROSS (KROSS je jen dodavatel).
  - Proforma 99000xxxx = přijatá zálohová faktura (řada 2618), text „Záloha - proforma KROSS <číslo>, zakázka <zakázka> (předplatba)“, předkontace Nevím, položky „kolo AMFLOW … (kód, EAN)“ + doprava, 0 %. Proformu přiřadit k faktuře podle zakázky/reference a kódu kola.
  - Proforma je nejlepší zdroj SKU, EAN a nákupní ceny nového kola. Hledat SQL: `FA.ID IN (SELECT RefAg FROM FApol WHERE FApol.SText LIKE '%AMTL%')` (receivedAdvanceInvoice). Nákupní cena AMFLOW = MOC / 1,21 × 0,75 (marže 25 %), na kartě zaokrouhlit na celé Kč.
  - Kód KROSS: AM + model (XC = PX, RC = PR, TL…) + verze (PR = Pro, ZZ = základ) + kolo (29/27) + X + velikost (16–20) + U01 + pořadové číslo KROSS. Pořadové číslo nejde odvodit. Kódy a EAN bývají i na kross.pl (v HTML produktu `"item_id"` a `"ean"`). Když kód ještě není, kartu lze založit s dočasným kódem (např. AMUE-CARBON) a poznámkou; přepsat dokud na kartě není pohyb.
  - Faktura 0900xxxxxx: příjemka (kolo + doprava jako vedlejší náklad, 0 %) → FP řada 2615, VS bez úvodní nuly, předkontace Zboží, členění PN, Datum KH = datum faktury, odpočet spárované zálohy → k úhradě 0.
  - Karty kol AMFLOW PR/PX existují (často bez EAN) – EAN doplnit z dokladu.
- KCK Cyklosport: dobírka hotově → FP + likvidace v pokladně; kódy KCK (Rubena, Mitas, Force), u Shimana kódy Shimano; řádek „Ost.prov.výn-zaokrouhlení“ = zaokrouhlení dokladu.
- Luxottica (Oakley): převodem 2107590396/2700, VS = číslo za lomítkem, adresář id 9115; faktura bez EAN; EAN brýlí z ceníků Pomocnik\Ceníky\Oakley (nejnovější první); B2B my.essilorluxottica.com (hesla se mění, nastavit nelze).
- Vilman: měsíční FP, předkontace „reklama“.
- Garmin Czech: adresář id 8541, účet 2106985249/2700, Zboží/PD, chodí na DOBÍRKU (UPS) → příjemka + FP (úhrada hotově, math2one) + pokladní výdej; kódy karet = kód Garmin (010-xxxxx-xx).
- Realdealcyclephile / RDCP (Isadore, SK): adresář id 11331, řada 2615, EUR, Zboží, členění PDzbožíEU (poslední doklad; starší PN), položky 0 %, účet SK5402000000003610077754 (SUBASKBX); kódy karet = kód položky z faktury (20xxx); příjemka i FP v EUR.
- Cyklospeciality: adresář id 8510, účet 1387436080/2700, Zboží/PD, splatnost ~40 dní.
- N Distribution (N distribution s.r.o., IČO 25092529, adresář id 10373; dovozce mj. Santa Cruz, Reserve, Bell, Cervélo, BMC, Kona, Fox): faktura e-mailem z noreply@ndistribution.cz (PDF, chodí na tomas@), Zboží, PD, FP řada 2611, KS 0308. Objednávky z B2B se platí kartou online přes GoPay („Neplaťte, uhrazeno platební kartou“, číslo karty na faktuře není) → FP s formou úhrady Plat.kartou (creditcard), platbu spáruje bankovní úloha. Kód karty = kód položky N Distribution (např. 89-25218). Doprava „PPL balík B2B“ = vedlejší náklad (dle ceny); řádek „Kartou online GoPay“ za 0 Kč ignorovat. Data pro novou kartu (název, EAN, MOC) z veřejného e-shopu dodavatele n1shop.cz BEZ přihlášení: https://www.n1shop.cz/vyhledavani?q=<kód> → detail produktu (Kód, EAN, cena s DPH = MOC karty). Kvůli chybějící MOC fakturu N Distribution neodkládat (zdroj = e-shop dodavatele, ne web výrobce). Zapletená kola Reserve: členění SKLAD/Eshop/Komponenty/Zapletená kola/Gravel/RESERVE (id 3020, založeno 2. 12. 2026), výrobce RESERVE, název ve tvaru „zapletená kola RESERVE <model> <náboj> 700c Center Lock 12x100/12x142 Shimano HG“ (jako karty MAVIC/ZIPP).
- Wahoo (Wahoo Fitness LLC; v Pohodě přes fiskálního zástupce VAT INSTITUTE Fiscal Representation B.V., adresář id 8632): pár objednávek ročně. Faktura e-mailem na info@ z NetSuite (PDF, „Invoice / Rechnung <číslo>“), EUR, DDP, splatnost 20 dní, Tax 0. Příjemka i FP v EUR (kurz ČNB k datu faktury), položky 0 %, FP řada 2615, Zboží, PN, příkazem na IBAN Wahoo z faktury (J.P. Morgan Dublin), KS 0308, VS = číslo faktury. DPH z pořízení z EU vyměřuje účetní (interní doklady) – Claude jen poznamená do FP. Kódy karet = SKU Wahoo (pozor: karta WFBKTRI25-3CC = SKU WFBKTR125-3CC; karta WFBKTR125-11S112 = SKU WFBKTR125-11S1128). Název „pedály Wahoo/Speedplay …“, „kufry Wahoo/Speedplay …“, „trenažér Wahoo …“, výrobce WAHOO SPEEDPLAY (pedály, kufry) nebo WAHOO.
  - Chybějící karta: kód připsat do Ceníky\Wahoo\hledat.txt a fakturu odložit s důvodem „čeká na data Wahoo (stáhnou se v :46)“; další běh kartu založí z wahoo_produkty.csv (název, EAN, MOC) a fakturu navede. Uživatele o přihlášení do B2B nežádat (data z B2B stahuje pomocník, kap. 2).
  - Prodejní cena (rozhodnutí uživatele 2. 12. 2026): Prodejní = Běžná = MOC v EUR × 25, zaokrouhleno na nejbližší …99 Kč, NIKDY pod MOC × aktuální kurz ČNB; Sleva VIP = 90 % prodejní (MIN a FAM se počítají z nákupní ceny, neměnit). Přeceňovat JEN položky právě naskladněné na faktuře (nové karty i existující karty z faktury), ne celý sortiment Wahoo. U nové karty uvést v přehledu ceny v ČR (Heureka, Kolokram, Koloshop, Canyon) – konečnou cenu rozhoduje uživatel. Celý sortiment přeceněn 2. 12. 2026 (17 karet; Speedplay Zero 65 mm 6 999 Kč).
- iPodnik cloud: adresář id 8740, účet 233615807/0300, služby-ost./PD; roční servis POHODA = zálohová faktura 26VZFxxxx + vyúčtování 26FVSxxxx s odpočtem zálohy (k úhradě 0).
- Anthropic (Claude): řada 2615, služby-ost., PN, bez adresáře (adresa v dokladu); placeno kartou z CZK účtu → FP v Kč v částce z banky, EUR jen v textu; placeno z Revolutu (EUR) → FP v EUR s kurzem ČNB. Na faktuře „reverse charge“ – členění nechat účetní.
- FISA CZ (účetnictví), Jablotron, Col de Bonte (Assos) chodí na marek@.
- Progress Cycle: kódy karet mají předponu PS před kódem Progressu (feed a překódování viz skill bsadmin). Fizik se nakupuje od Aspire, ne od Progressu – staré karty Fizik s kódy Progressu jsou mrtvé.
- Agora (AGORA DMT, a.s.) = Peak Design, bez feedu. Položky faktury mají kódy Agory PDM… – párovat je podle EAN na existující karty z feedu OneFive v SKLAD/!Importy/Peak Design (kódy výrobce, např. M-MX-CP-BK-1). Tyto karty Claude při příjmu použije a sám přesune do hlavního skladu; nové karty s kódy PDM nezakládat (26. 11. 2026).
- ZOOKEE s.r.o.: objednávky přes B2B, dobírka PPL, bez feedu. Data pro nové karty (MOC, VOC, EAN) z B2B zookee.cz po přihlášení (26. 11. 2026).
- ARIGA (světla Fenix): Tomáš sám do B2B ARIGA přístup nemá, mají ho kolegové (3. 12. 2026).
- Cyklomax (CYKLOMAX, spol. s r.o., IČO 49704281): adresář id 8766, účet 553050227/0100, KS z faktury (0008), Zboží/PD, převodem. Faktura chodí na tomas@ jen jako odkaz z b2b@cyklomax.cz („ZOBRAZIT FAKTURU“, vyžaduje přihlášení) – stahuje ji cyklomax.ps1 (kap. 2). originalDocument = FO-RRRR-164-xxxxxx, VS = 164 + poslední číslice roku + číslo (např. 1646016842); dopravné DOPR = vedlejší náklad. Kódy Cyklomaxu (např. 24152) se s kódy karet neshodují – kartu hledat podle názvu/modelu (např. ICSM8000146). Komisní LAKE viz pravidla komisu.
- LAKE: dodavatel v Pohodě vždy Cyklomax. ASSOS EAN 2220… ponechat.
- SIDI od 5. 12. 2026 dodává Schindler (už ne NASSA): karty SIDI včetně karet v KOMIS mají dodavatele Schindler a ceny Schindleru. Dřív NASSA = komis, faktury za prodaný komis za měsíc.
- Dokumenty dodavatelů (ceníky, předobjednávkové tabulky, obchodní podmínky, katalogy) patří do OneDrive „4 KLUCI OD KOL/Ceníky/<rok>/<Dodavatel>“ – rok = rok, pro který ceník platí, ne datum e-mailu (5. 12. 2026).

### Pomocník – pošta
- Stahuje od $PostaOd (2026-11-01). Starší období: do OneDrive\Pomocnik\Posta\stahnout_obdobi.txt dát řádky „RRRR-MM-DD RRRR-MM-DD“ – každá schránka je jednou dostáhne (značka .hotovo v adresáři stav).
- Schránky: info@ a marek@ (účet User, režim eml), tomas@ (účet Tomas, režim přílohy). Nová schránka = řádek v $PostaSchranky + heslo `nastav-udaj.ps1 posta_<název>` pod správným účtem Windows.
- Zvonek: posta.ps1 (účet User) každých 10 min (v :02, :12, …) hlídá nové soubory v „1 Nahrát sem“, Posta\* a Faktury\ a nezpracované zapíše do Pomocnik\stav_claude\novinky.txt (soubor zmizí, když jsou všechny cesty v zpracovano.txt). Soubory existující při zapnutí jsou v D:\Pomocnik\stav\zvonek_videno.txt (vyřazením řádku se soubor vrátí ke zpracování). Záznam logy\zvonek_*.log.
- Plánovaná úloha „Zpracování nových faktur“ (model Opus 5.5, auto schvalování, vázaná na PC KANCL): Po–So každou hodinu v :07 od 8 do 20 h + ručně „Run now“; bez novinky.txt hned končí. Spouštění přes API (routines/fire) u úloh vázaných na počítač NENÍ – jen rozvrh; minimální interval 1 hodina.
- Úloha vázaná na počítač musí mít připojené složky (D:\Pomocnik, …\OneDrive…\Pomocnik). Složky, instrukce, model ani oprávnění nejdou měnit z webu – jen v aplikaci Claude na KANCL (Scheduled › úloha › úprava). Aplikace Claude na KANCL musí běžet. Čas v historii úloh je ve 12h formátu (9:18 PM = 21:18).
- Úloha Posta-Tomas běží pod účtem Tomas – účet potřebuje právo „Přihlásit se jako dávková úloha“ (SeBatchLogonRight), jinak chyba 2147943785 a úloha nikdy nepoběží. Kontrola: Get-ScheduledTaskInfo (LastTaskResult 267011 = nikdy neběžela), protokol Microsoft-Windows-TaskScheduler/Operational.

### Složky
- Denní příjem: `Pomocnik\Faktury\` – 1 Nahrát sem, 2 K tisku, 3 Archiv skenů, 4 Dotazy (do 19. 11. 2026 byly v „4 KLUCI OD KOL\AI\Doklady“, ta složka už neexistuje).
- Zaevidované PDF přejmenovat na číslo dokladu v Pohodě; skeny po zaevidování do archivu.

## 5. Skladové karty a zásoby
### Názvy karet
- Při každém příjmu zboží název zkontrolovat a opravit, i u karet z feedu (koš, !Importy mají název bez typu). Pravidla názvů jsou ve skillu bsadmin (Názvy karet); technika přejmenování v kap. 3.
### Pole nové karty
- kód, název, EAN, MJ ks, sklad SKLAD, členění podle podobných karet, DPH nákup/prodej 21 %, Odbyt zaškrtnutý, Internet VYPNUTÝ, typ ceny SK, nákupní cena, prodejní s DPH = MOC, Běžná = prodejní, Výrobce VŽDY (velkými). Dodavatel zatím ne.
- U elektrozařízení navíc VŽDY recyklační příspěvek (viz „Recyklační příspěvek“ níže).
- Nová karta: správný název, kategorie, EAN, prodejní cena atd. – z B2B portálu nebo katalogu dodavatele. Automatické čárové kódy se nepoužívají.
- Odkud MOC, když není ve feedu ani v Ceníky (pořadí): 1) veřejný katalog/web dodavatele (Paul Lange: viz Dodavatelé), 2) B2B přes uložený údaj a stahovací skript. Web výrobce jako zdroj MOC NEPOUŽÍVAT (rozhodnutí 27. 11. 2026) – MOC jen od dodavatele. Fakturu odložit jen tehdy, když MOC nenajde ani jeden z těchto zdrojů – a v důvodu napsat, které zdroje už zkusil.
- Karty mají fixovanou Prodejní i Běžnou cenu (Běžná = referenční pro slevy, záložka Slevy).
- Stejný kód ve více skladech (SKLAD, KOMIS, SERVIS, TEST, Cyklospeci, Import); „Koš-sklad“ = staré karty, neřešit.
- Ocenění zásob: vážená nákupní cena (VNC). VNC komisu je nespolehlivá.
- **Sklad KOMIS = konsignace, NE vlastní zásoba** (3. 12. 2026): zboží jen zapůjčené dodavatelem (např. kola Cannondale od ASPIRE – Aspire fakturuje až prodané kusy; dříve SIDI od NASSA). Nepočítat do stavu a ocenění vlastních zásob ani do inventury (účetní ho do inventury nikdy nezahrnuje). Sklad „Cyklospeci“ je naopak vlastní sklad firmy.
- **Faktura za prodaný komis** (např. Cyklomax LAKE „z komise“; 18. 11. 2026): nová příjemka NEVZNIKÁ. Najít příjemku, kterou komisní zboží přišlo, v ní přepsat nákupní cenu na cenu z faktury a pak tuto konkrétní položku příjemky dát do přijaté faktury. Příjemku XML upravit neumí – oprava ručně v Pohodě na vzdálené ploše, vždy PŘED založením FP. Fakturované, ale dosud neprodané komisní kusy → převodka z KOMIS do vlastního skladu.
  - Od 5. 12. 2026 smí automatický hodinový běh faktur opravu ceny v příjemce na obrazovce udělat sám a komisní fakturu navést (dřív se tyto faktury odkládaly do běžného chatu).
- Úklid karet do koše a názvy na webu: viz skill bsadmin.
### Recyklační příspěvek u elektrozařízení (6. 12. 2026)
Tomáš 6. 12. 2026: „když se navádí elektrozařízení, musí se řešit recyklační poplatky“. Zákon 542/2020 (§ 73) ukládá i poslednímu prodejci uvádět recyklační příspěvek na dokladu (prodejka, faktura) odděleně od ceny; na cenovkách a webu povinný není, cena ho ale musí obsahovat.
- **Kdy:** při každém navádění příjemky/faktury se zbožím, které je elektrozařízení, a při zakládání nové karty elektra. Karta bez příspěvku = doplnit hned (XML níže), nečekat na pokyn.
- **Co je elektrozařízení:** elektrokola; světla, blikačky, čelovky (i se zabudovanou dobíjecí baterií); navigace, cyklopočítače, radary, snímače, wattmetry (i kliky/pedály s wattmetrem); hodinky; trenažéry a ventilátor Headwind; nabíječky; elektronické řazení AXS/Di2 (přehazovačky, přesmykače, páky ED, ovladače/pody, sady, upgrade kity, kabely a propojky Di2); Reverb AXS; motory a displeje e-kol (Bosch Kiox/Purion/Intuvia, Shimano); kabeláže; powerbanky; Knog Scout.
- **Helmy se světlem v balení nebo zabudovaným** = elektrozařízení → zkratka Světla (Tomáš 6. 12. 2026: „Vento Kudo světlo má součástí balení“): Fizik Vento Kudo, Kudo Aero a Terra Kassis (světlo v balení), POC Omne Beacon, Giro Ethos, Uvex Urban Planet LED; samostatná světla na helmu (Fizik, POC Beacon LED) taky Světla. Bez světla: Fizik Kyros (jen kompatibilní), Kunee, POCito Omne (Beacon LED se kupuje zvlášť). U nové helmy vždy ověřit u výrobce „Included light“.
- **Bez příspěvku:** běžná kola s AXS/Di2/SmartSense (Aspire na ně příspěvek neúčtuje); baterie a akumulátory včetně CR2032 (vlastní režim – oddělený příspěvek se u přenosných baterií neuvádí); držáky, gumičky, kryty, náhradní díly, řetězy; pláště na kola (zákon o pneumatikách se jízdních kol netýká).
- **Agenda Pohody „Recyklační příspěvky“** (Zásoby → Recyklační příspěvky; text na dokladu „Cena zahrnuje recyklační příspěvek“). Zkratky (částka bez DPH / ks):

| Zkratka | Kč | Použití |
|---|---|---|
| ebike | 25,21 | elektrokola Aspire (Cannondale, Whyte) – sazba z faktur Aspire (např. 202503729: „Elektrická vozítka, elektrokola… 25,21 bez DPH za ks“). AMFLOW zatím taky ebike – Tomáš řeší s dovozcem (KROSS). |
| GAR | 1,68 | Garmin navigace, radary, Varia – Garmin Czech na faktuře „5.45 Recyklační příspěvek (1,68 Kč/ks)“ |
| GARSNIMAC | 0,84 | Garmin snímače, pedály Rally |
| 5.11 | 3,05 | váha Garmin |
| CAT | 1,50 | cyklopočítače, navigace a snímače ne-Garmin (Wahoo, Hammerhead, Lezyne, Cycplus), wattmetry, displeje Bosch |
| Světla | 2,10 | světla, blikačky, čelovky, Lezyne LED, Exposure, SmartSense světla/radar, Knog |
| MAL100 | 0,90 | malá elektronika do 100 g: hodinky, kabely/propojky Di2, ovladače AXS, kabeláže, snímač STePS |
| MAL1000 | 2,90 | malá elektronika nad 100 g: přehazovačky, přesmykače, páky AXS/Di2, sady, Reverb AXS, nabíječky, motory, Headwind |
| VELDO25 | 12,90 | trenažéry do 25 kg (Kickr, Core, Climb, Rollr, Neo 2T) |
| VELOD25 | 27,00 | trenažéry nad 25 kg (Kickr Bike, Kickr Move, Tacx NEO Bike) |

- **Částka – pořadí zdrojů:** 1) faktura dodavatele (řádek nebo poznámka „Recyklační příspěvek…“ / „cena zahrnuje recyklační příspěvek…“) – když se liší od zkratky, založit pro dodavatele novou zkratku nebo upozornit Tomáše; 2) existující zkratka stejné kategorie; 3) veřejný ceník ELEKTROWIN (2026: elektrokola 27,00, svítidla 2,10, cyklopočítače 1,50, GPS 5,10, ostatní malá 0,1–5 kg 2,90 Kč).
- **XML (ověřeno 6. 12. 2026 na 757 kartách):** `stk:update` + `ftr:id` a ve `stk:stockHeader`: `<stk:recyclingContrib><stk:recyclingContribType><typ:ids>ZKRATKA</typ:ids></stk:recyclingContribType><stk:coefficientOfRecyclingContrib>1</stk:coefficientOfRecyclingContrib></stk:recyclingContrib>`. Stejný prvek i při zakládání karty. Při čtení (listStock) je v `stk:recyclingContrib`. SQL sloupec pro filtr se nepodařilo najít (RefRecPr, RelRP… vrací 0) – karty bez příspěvku filtrovat lokálně z odpovědi. Seznam doplněných karet: `D:\Pomocnik\hlidac\coi\recyklacni_prispevky_doplneno.csv`.
- **Dovoz napřímo** (AMFLOW od KROSS z Polska): kdo uvádí elektrozařízení na český trh jako první, je „výrobce“ a musí být v kolektivním systému – řeší Tomáš s dovozcem.

### Cenovky (štítky) k příjemce – jen na pokyn (6. 12. 2026)
- Tiskne se **jen když o to Tomáš nebo kolega řekne** („vytiskni štítky k příjemce 26SP…“) – po založení příjemky automaticky NEtisknout (Tomáš 6. 12. 2026: „jenom když řekneme“).
- Skript na KANCL: `cd D:\Pomocnik` a `.\stitky\stitky-prijemka.ps1 -Prijemka 26SP00920[,26SP00921] [-Tisk] [-JedenNaPolozku]`. Bez `-Tisk` jen náhledy (PNG do `stitky\nahled`). Data přes mServer: položky příjemky (`SKPP.Cislo IN (…)`, jen řádky se skladovou zásobou), z karty název a `stk:sellingPrice` (s DPH; když payVAT=false, dopočítá se sazba). Výchozí 1 štítek na každý kus, `-JedenNaPolozku` = 1 na položku.
- Tiskárna **Brother QL-700** připojená k KANCL (USB, sdílená, tiskne se na ni i z Pohody), role **54 × 17 mm** (papír ovladače „17mm x 54mm“, na šířku). Vzhled jako sestava v Pohodě: Arial, název 7 b. na střed (max. 2 řádky), cena 12 b. tučně. Zkouška bez štítků: `-Tisk -Tiskarna 'Microsoft Print to PDF'`. Po tisku zkontrolovat `Get-PrintJob -PrinterName 'Brother QL-700'` (prázdná fronta = vytištěno).
- Plán: řádek se složením textilu česky (audit ČOI) na štítek **54 × 29 mm** (role Brother DK-22210, nekonečná 29 mm, délka 54 mm); název 8 b., složení 6 b., cena 14 b. Složení bude volitelný parametr karty. Návrh v chatu 6. 12. 2026, doladí se, až bude role.

### Návody a prohlášení o shodě k dokladům (od 6. 12. 2026)
- **Zákazník** dostane v e-mailu s dokladem z Pohody (Tisk → PDF ▸ Odeslat PDF e-mailem) černé tlačítko „Návody a prohlášení o shodě k Vašemu nákupu“. Je v šabloně Uživatelské nastavení → E-mail → Výchozí vzhled zprávy (uživatel Admin), blok `<!-- NAVODY -->`. Odkaz `…/Navody/navody.html?d=&lt;CisloDokladu&gt;` – Pohoda proměnnou dosadí i do href (ověřeno). Proměnné šablony: jen EmailDokladu, EmailDokladu2, CisloDokladu, NazevSestavy, AktualniSestava, DokumentyDokladu (položky ani SQL pole nejdou). Pohoda načte šablonu (i pracovní datum) při otevření účetnictví: instance otevřená před změnou posílá dál starou šablonu bez tlačítka a doklady v ní dostávají datum dne otevření (7. 12. 2026: prodejka 26PH03306 z Pohody na KANCL otevřené od neděle – e-mail bez tlačítka a datum 6. 12.). Po změně šablony proto zavřít a znovu otevřít Pohodu ve všech relacích uživatele Admin.
- **Faktury z e-shopu** (robot BSADMIN „Vydané PDF faktury“ ve 20:00, jen e-shop a jen ten den) mají stejné tlačítko od 6. 12. 2026 – šablona Pdf faktury v BSADMIN (skill bsadmin → E-maily).
- **Stránka** `https://cdn.4kluciodkol.cz/data/user-content/Obr%C3%A1zky/Eshop/Navody/navody.html` (FTP `/Obrázky/Eshop/Navody`, CDN necachuje) načte `doklady/<číslo>.json` a ukáže výrobky s tlačítky na PDF. V JSON jen názvy výrobků a odkazy, žádné osobní údaje. Zdroj stránky `D:\Pomocnik\navody\web\navody.html`.
- **Otík:** úloha `\Pomocnik\Navody` každé 2 min 5:03–23:59 spouští `D:\Pomocnik\navody\navody-doklady.ps1`: nové a změněné prodejky (`lst:listProdejkaRequest`) a vydané faktury (`ftr:lastChanges`) → skladové karty položek → skupiny z `navody-mapa.json` → JSON + chybějící PDF na FTP. Ručně: `-Cisla 26PH02895 [-Vynutit]`, `-Test`.
- **Mapa** `D:\Pomocnik\navody\navody-mapa.json`: skupina = `nazev`, `podminka` (SQL na SKz.Nazev; vyhrává první skupina, proto specifičtější výš), `odkazy` (`popis` + `soubor` z `D:\Pomocnik\navody\pdf\<Značka>\` nebo `url`). PDF stahovat k nám (výrobci odkazy mění). Hotovo: Fizik (CZ návod z Aspire + DoC), POC (DoC z pocbrandportal.com, Frontify – seznam přes prohlížeč/JS; 7. 12. 2026 český návod od Levelsportu `POC/poc-navod-cz.pdf` – tiskové PDF ořezané na formát A6, platí pro cyklo helmy, POCito, cyklo brýle, chrániče a rukavice; skupiny „POC – ostatní …“ za modelovými skupinami dávají návod i kartám bez prohlášení, např. Kortal; lyžařské zboží POC – Fornix, Obex, Fovea, Zonula – návod nemá; české výstražné štítky na helmy od Levelsportu jsou v `pdf\POC\stitky`, zákazníkovi se neposílají), Giro (6. 12. 2026: CZ návod od Tomáše pro všechny cyklistické helmy + DoC podle modelu z revelyst.com/compliance-certificates.html – tabulka DataTables, data přes JS `jQuery('table').DataTable().rows().data()`, PDF ke stažení `https://vistaoutdoor.widen.net/content/<id>/original/x.pdf`; DoC obsahují i českou stranu; Atmos II, starší Montaro MIPS a Aether FS jen návod), Oakley brýle (6. 12. 2026: DoC podle modelového čísla z kódu karty OO9406-0837 → OO9406; API `https://www.essilorluxottica.com/api/getConformityData/?input=0OO9406` vrací JSON s `uri` na PDF (model s nulou na začátku, GTIN doplnit nulami na 14 míst); PDF má i českou stranu; helmy Oakley DRT5/ARO3/MOD3 tam nejsou), Uvex (návody s češtinou: úložiště `https://stouvuppmedia.blob.core.windows.net/documents` – seznam `?restype=container&comp=list`; cyklo helmy `uv-radhelm_row.pdf` str. 22–24, brýle `uv-eyewear.pdf` (čeština jen sloupcem na archu → vysázeno), lyžařské helmy `uv-skihelm_row.pdf` 22–25, lyž. brýle `uv-skibrille_eu.pdf` 30–33; tamtéž návody Hiplok `hl-*.pdf`. Portál DoC hledá i podle části čísla položky – `q=S5330738` vrátí všechny barvy modelu, když EAN karty Uvex nezná; ruční doplnění do `uvex-doc.json` s polem `pozn`. 6. 12. 2026: DoC je pro každý EAN zvlášť – portál `https://api.uvex.de/ce-declarations/?organizations[]=0300&language=CS&variant=default&layout=default&searchLanguage=cs&q=<EAN>` vrací odkaz `…_CE_CS_R<rev>.pdf`; tabulka EAN → zdroj `D:\Pomocnik\navody\uvex-doc.json` (1 917 EAN, obnovit skriptem `D:\Pomocnik\hlidac\coi\uvex_ean.ps1` podle `uvex_karty.csv`); skupina mapy s `podleEan` + `eanSoubor` → skript PDF stáhne až při prvním prodeji), Mavic (návod k helmám `api.mavic.com/media/file/guide_dutilisation_des_casques-….pdf` má češtinu na str. 8–9 – pdftotext ji kvůli kódování písma nepozná, vícejazyčné návody kontrolovat i obrázkem stránky; vytažená česká verze `Mavic/mavic-helmy-navod-cz.pdf`; DoC z produktových stránek mavic.com – `/en-int/sitemap.xml`, na stránce jediný PDF z api.mavic.com – a z archivu `tech-mavic.com/tech-mavic/technical_manual/data/docs/themes/2_<N>.pdf`; Cosmic Pro, Ksyrium Pro, Crossmax SL Pro, Crossride, XA Pro, Azur bez DoC), Rascal helmy (DoC z rascal-bikes.cz), woom READY (návod s češtinou + DoC jen anglicky z mediahub.woom.com). Prohlášení jen v cizím jazyce dostanou vedle originálu tlačítko „Prohlášení o shodě (český překlad)“ – informativní překlad ve firemních písmech, skript `pomocnik/navody/zdroje/prohlaseni-preklady-cz.py` (6. 12. 2026: woom READY, Mavic Aksium Elite a Comete Ultimate MIPS; prohlášení Mavic z roku 2022 odkazují na zrušenou směrnici 89/686/EHS a britský subjekt SGS UK – aktuální je v úkolu pro Tomáše). Zbývá: prohlášení o shodě helem Oakley, Mavic, Rascal, Woom, Cannondale (český návod už z Aspire), Petzl, Assos, POC Kortal a Obex a návody k lyžařskému zboží POC.
- **Aspire (od 6. 12. 2026):** karty, které nemají skupinu v mapě, dostanou dokumenty z B2B Aspire. Platí pro celou nabídku z feedu Aspire, která je opravená (na webu) nebo skladem – kola, pláště, Motorex, Peaty's, doplňky… Skript `D:\Pomocnik\navody\aspire-dokumenty.ps1` (úloha `\Pomocnik\Navody-Aspire` denně 22:47, limit 3 h, zámek proti souběhu):
  - cíl = čísla karet Aspire (KarCislo) z feedu `Ceníky\Aspire\Aspire_katalog.xml`, která jsou na webu (kódy z `web/hledani/kody.json` a `index.json` na GitHubu) nebo skladem (mServer `SKz.StavZ > 0` a kód z 8 číslic);
  - v B2B: našeptávač `POST /Katalog/AutoCompleteSearch` s JSON `{"term": EAN}` (položka s `Id` = KarCislo; když EAN nenajde, zkusí název) → `/<FriendlyUrl>?viewName=IndexDetailModal` (v HTML `openModal(<polozkaId>)`, 28 kB místo 800 kB celé stránky) → `/Detail/LoadDocuments?polozkaId=…&viewName=Documents` (sekce podle `<th>`, velikost „815 Kb“). Hledání podle kódu karty nefunguje, jen podle EAN nebo názvu;
  - pro zákazníka jen PDF z `/Downloads/` (veřejné i bez přihlášení): Uživatelské návody (bez retail guide, dealer, B2B), Safety Data Sheets, z Ostatních jen GPSR. Ne: ceníky, marketing, techbooky, PPWR a odkazy na SharePoint složky (prohlášení o shodě kol Cannondale, bezpečnostní listy Motorex, Peaty's, Maxxis, SRAM – zatím nepoužito);
  - kopie do `pdf\Aspire\`, tabulka `D:\Pomocnik\navody\aspire-doc.json` (produkty → `dok` a `odk` s popisky tlačítek; dokumenty → `soubor`, `zdroj`, `jazyk` cs/en/x, `kb`, `odkaz` ftp|aspire, `stav`; `ean` → KarCislo). Nečeské nad 20 MB vedou odkazem na Aspire, ostatní na FTP až při prvním prodeji. Výrobky se obnovují po 30 dnech. V neděli ověří odkazy na Aspire; nefunkční přepne na naši kopii a přepíše dotčené doklady (`navody-doklady.ps1 -Cisla … -Vynutit`). Záloha `pdf` a tabulek do `OneDrive\Pomocnik\Navody` (robocopy jen kopíruje, nic nemaže). Ručně: `-Kar 00101895,00070469`, `-Max 50`, `-Kontrola`, `-BezZalohy`;
  - `navody-doklady.ps1`: poslední dataPackItem vrací kód a EAN všech karet dokladu; karta → KarCislo podle kódu `^\d{8}(-|$)`, jinak podle EAN. Skupiny z mapy mají přednost (Giro, Oakley, Uvex, Mavic helmy, Fizik, POC…).
- Související odkazy na kartě Pohoda přes XML **nezapíše** (stk:update vrátí ok, nic neuloží; ani listStock je neexportuje) – proto mapa. Prodejky: tabulka položek `PHpol` (`PH.ID IN (SELECT RefAg FROM PHpol WHERE PHpol.SText LIKE …)` funguje).

## 6. Banka
### Účty v Pohodě
- Fio CZK, Fio EUR (pohyby od dubna 2026), Oberbank CZK (OBCZ), Oberbank EUR, Revolut (od 11/2026), pokladna.
- GP = analytika 221003 (Global Payments). ZAS = analytika 221010 (Zásilkovna – dobírky).
- Oberbank: kontokorent 6 mil. Kč; leasing auta cca 1,1 mil. Kč.
- Při párování/opravách vždy aktualizovat i kontrolní tabulku banky.

### Global Payments (projekt „Výpis GP“)
- Dva terminály v prodejně + e-shop; výplaty na Oberbank. Merchant ID 684240001 prodejna, 684240002 e-shop.
- Od 17. 11. 2026 DENNĚ (místo měsíčně): jeden denní výpis na účet GP za každé avízo, jeden pohyb na doklad s VS (číslování navazuje na GP010, 011, 012…).
  - Avíza chodí na tomas@ od merchant.portal@b2b.gpe.cz (příloha XML), složka „GPE“ v Doručené poště.
  - Když uživatel daný den neuzavřel prodejky do denní pohledávky, výpis toho dne odložit a připomenout mu to v Todoistu, dokud den není uzavřený.
- Postup: kontrola denních pohledávek „Tržba Plat.kartou“ proti prodejkám a avízům → GP-ucet-podklad-RRRR-MM.xlsx + GP-vypis-RRRR-MM.xml → import a automatická likvidace → u nespárovaných dohledat doklad a se souhlasem přepsat VS → znovu likvidace → tabulka pro účetní se všemi pohyby k dořešení.
- Avíza nesou od poloviny října číslo prodejky (2603100 = 26PH03100) nebo faktury. Faktury v cizí měně likvidovat ručně.
- Pohoda Načtení avíz GPE nefunguje s výplatami po terminálech – vlastní XML výpis zůstává.
- Pravidla: artefakt „Výpis GP“ https://claude.ai/artifact/EhbQPhj2rVX6nAtmB4vEz6

### Zásilkovna
- Nový způsob platí od 1. 10. 2026. Do září zůstávají zápočty interními doklady a zpětně se nic nemění.
- Analytika 221010 „Zásilkovna – dobírky“ je na stejném řádku rozvahy jako 221003 GP. V Bance je účet ZAS.
- Pomocník stáhne PDF i CSV do Pomocnik\Faktury\Zasilkovna\RRRR\Zasilkovna_<č.faktury>.pdf/.csv.
- Každý týden (jedna faktura Zásilkovny) se na účet ZAS importují tyto pohyby:
  - Příjem za každou vybranou dobírku z CSV (sloupec „Vybraná dobírka“ > 0). Předkontace 1Bp, likvidace vydané faktury podle „Vaše obj. č.“ = číslo objednávky. FV hledat podle VarSym i podle Čísla obj. (FA.CisloObj) a likvidovat podle čísla FV. Pohyb, který při importu zůstal bez vazby, dopárovat automatickou likvidací pravidlem 7.
  - Výdaj za fakturu Zásilkovny za služby (přijatá faktura, VS = číslo faktury). Předkontace 1Bv, likvidace FP. Faktura je „uhrazeno zápočtem“.
  - Výdaj za převod výplaty na Oberbank = dobírky − služby. Předkontace 261-odvod.
- Na Oberbank má příjem „PLATBA CESKOMORAVSKA“ předkontaci 261-příjem.
- Po každém týdnu musí být účet ZAS na nule. Výplata, která na Oberbank ještě nepřišla, zůstává jako zůstatek.
- Faktura bez dobírek (např. 6010729954, 181,96 Kč) se hradí převodem z Oberbank, ne přes ZAS.
- Zpracováno je období 1. 10. – 8. 11. 2026, faktury 6010648199 až 6010739972 (43 dobírek). Před dalším týdnem vždy ověřit přes mServer, že faktura už v Pohodě není.
- Číslo balíku se píše do Poznámky vydané faktury (u Zásilkovny bez mezer) co nejdřív po uložení faktury. XML to neumí (FV nejde upravit) – skript zásilky založí, číslo se zatím zapisuje ručně v Pohodě. Plán (27. 11. 2026): zásilka vznikne po zaškrtnutí parametru „Připraveno k odeslání“ v přijaté objednávce a Claude pak vytvoří FV z objednávky už s číslem zásilky v Poznámce. Parametr je založený (27. 11. 2026): Volitelné parametry → Objednávky, název „Připraveno k odeslání“, db pole **VPrPripravOdesl**, Ano/Ne, jen Přijaté objednávky; ve formuláři je v panelu „BSSHOP – Automatické stavy objednávek“ hned pod „Připraveno k odběru“ (pravé tlačítko v panelu → Úprava formuláře; nový parametr se vloží dvojklikem v seznamu a posouvá šipkami po 1 px). V XML objednávky: `<typ:parameter><typ:name>VPrPripravOdesl</typ:name><typ:booleanValue>…`.
- **Odeslání objednávek (od 27. 11. 2026):** skript `D:\Pomocnik\odeslat-objednavky.ps1` běží každou minutu z `zasilky-auto.ps1` (úloha \Pomocnik\Zasilky). Najde objednávky s VPrPripravOdesl = 1 (SQL `OBJ.VPrPripravOdesl = 1`, ověřeno) bez vydané faktury, podle řádku v Poznámce (ZAS / ZASSK / ZAS:$106 / GLSParcel / GLCZ) založí zásilku a vytvoří FV přenosem objednávky (`inv:links` → receivedOrder, číslo objednávky; hlavička jako ruční FV e-shopu: VS = č. objednávky, dnes, Datum KH DPH, splatnost +1 den, předkontace Nevím, členění UD, text „Fakturujeme Vám zboží dle Vaší objednávky:“, účet OBCZ, KS 0308, středisko 4kluciodko, činnost z objednávky, Poznámka s číslem balíku). Přeskočí PPL/osobní odběr, GLS Slovensko a objednávky v cizí měně. **GLS (rozhodnutí 3. 12. 2026):** zásilky GLS založené skriptem se při tisku v aplikaci MyGLS zdvojovaly (ručně založené ne) – skript proto GLS zásilku jen PŘIPRAVÍ, štítek se tiskne v MyGLS stejně jako u ručních zásilek a FV vznikne až PO vytištění štítku (s číslem balíku). Bez souboru `D:\Pomocnik\stav\odeslani_ostre.txt` jen NÁVRH do OneDrive\Pomocnik\Odeslani\navrh, se souborem ostře. Log `logy\odeslani_RRRR-MM.log`, pojistka proti dvojí zásilce `stav\odeslani_hotove.json`.

### Prodejna
- Prodejky se denně uzavírají do ostatních pohledávek podle typu platby (karta × převod/QR). QR platby na Oberbank se likvidují automaticky.

## 7. Exporty, analytika a další
- E-shop = středisko „4kluciodko“, ostatní = kamenná prodejna. Doklady e-shopu (faktury, objednávky, zálohy, prodejky) se poznají podle tohoto střediska – doklady k vratkám (opravné doklady, výměny) musí mít středisko „4kluciodko“ VŽDY vyplněné (23. 11. 2026).
- Činnost na objednávkách e-shopu = zdroj zákazníka; způsob doručení je volitelný parametr vydané faktury.
- Výdejky označovat Činností: _VYD-PROD (prodej), _VYD-VRATK (vratka/reklamace/komis), _VYD-INTER (odpis).
- Komis (sklad KOMIS) se nepočítá do tržeb a zisku (výjimka 2026). Pojmy: Zisk, Markup (ne „marže“). Když Tomáš nebo kolegové řeknou „marže“, myslí přirážku na nákupní cenu, ne podíl z prodejní: „20% marže“ = nákup × 1,2 (+ DPH) (1. 12. 2026).
- **Textově prodané položky** (zboží bez faktury dodavatele, kolo složené z dílů): prodejka/FV s textovou položkou a k ní výdejka s textem „výdejka k faktuře č. …“. Výdejka se někdy zapomene – před inventurou dohledat textové položky v prodejkách a vydaných fakturách (i 2025) bez výdejky.
- **Ceny servisu** jsou v Pohodě v členění „Práce“ (zdroj pro ceník servisu na webu).
- Mzdy a odvody se platí příkazem .cfd z Oberbank (VS mzdy = IČO 08576726).
- Splátky půjčky společníka (z banky, po částech) jsou financování, ne náklad – ve výsledovce/zisku je nepočítat, v cashflow jako finanční tok (3. 12. 2026).
- Mzdy jsou výhradně v rukou účetní: mzdové a odvodové pohyby v bance (VS 8576726) Claude nepáruje, nelikviduje ani jinak neupravuje (17. 11. 2026).
