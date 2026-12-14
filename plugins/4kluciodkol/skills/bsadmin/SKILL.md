---
name: "bsadmin"
description: "E-shop 4kluciodkol.cz (BSSHOP/BSADMIN): karty a mastery, CSV importy, názvy, parametry, popisy produktů, obrázky, CSS a design webu, SEO, e-maily, vyhledávání, feedy, koš. Použij při čemkoli kolem webu a BSADMIN."
---

# BSADMIN a e-shop 4kluciodkol.cz

> **Aktuální verze skillu:** tento text mohl být načtený na začátku chatu a mezitím se změnit. Když uživatel napíše „aktualizuj skilly“ (nebo před větší prací v dlouhém chatu), přečti si aktuální soubory z GitHubu, repozitář **TOMODKOL/eshop-4k**: `plugins/4kluciodkol/skills/bsadmin/SKILL.md`, `…/pohoda/SKILL.md`, `…/popisy-produktu/SKILL.md` (verze je v `plugins/4kluciodkol/.claude-plugin/plugin.json`). Když se liší od toho, co máš načtené, řiď se verzí z GitHubu a krátce napiš, co se změnilo. Nový chat kvůli tomu zakládat není potřeba.

E-shop běží na BSSHOP; BSADMIN je program na vzdáleném serveru iPodnik (ne webová administrace). Data karet pocházejí z Pohody (viz skill **pohoda**). Je jeden e-shop s jednou jazykovou mutací. Podpora BSSHOP je pomalá, takže co jde, řešíme sami. Práce na webu u BSSHOP neobjednávat (trvá dlouho a stojí peníze) – udělat to s Claudem sami (1. 12. 2026).

### Co patří sem a co do skillu pohoda
- **Sem (bsadmin):** vše, co vidí zákazník na 4kluciodkol.cz a jak se tam dostane – názvy karet, kategorie (členění SKLAD/Eshop/… z pohledu webu), hodnoty parametrů a filtry, mastery, popisy, fotky a videa, CSV importy, ovládání BSADMIN, CSS a design, SEO, e-maily, vyhledávání, koš, cenovky (vycházejí z designu webu).
- **Do pohoda:** doklady, banka, dodavatelé a jejich faktury/proformy, mServer, XML a SQL. I když jde o kartu pro web, technika zápisu do Pohody (XML pro kartu, členění, parametr, ID polí) je ve skillu pohoda.
- **Překryv:** pravidlo je jen v jednom skillu, druhý na něj odkazuje jednou větou. Nové pravidlo zapsat podle toho, KDE se provádí (v BSADMIN / na webu vs. v Pohodě).

**Než začneš pracovat na webu, přečti dokument „E-shop 4K – stav a rozhodnutí“** (https://claude.ai/artifact/7DcPoZeGC2Z7UcDWVkGNCu, Claude Docs). Je v něm aktuální stav, rozhodnutí a otevřené úkoly. Když se něco rozhodne, dopiš to tam.

## Kdo co smí (platí pro každého Clauda – Tomášova i Ondrova)
- **Obsah karet bez ptaní:** popisy, krátké popisy, názvy, tabulky velikostí, klíčová slova, fotky a videa připravit a nahrát přes složku Importy (soubory `import-…csv`, `galerie-…csv`) a Fotky\<Značka>. FTP i import dělá Claude, ne uživatel. Výsledek ověřit na webu.
- **Tomášův Claude má trvalé povolení na všechno (28. 11. 2026):** „to povolení máš ode mě vždycky na vše“. Neptat se a nečekat na OK – texty a SEO kategorií, struktura kategorií, zapnutí Internetu, mastery (Seskupit položky), parametry, přesuny karet, nastavení BSADMIN, roboti, automatické úlohy, CSS, Záhlaví/Zápatí. Udělat, ověřit na webu a poslat přehled, co se změnilo (u větších zásahů do vzhledu nebo nastavení předem uložit zálohu). Ptát se jen, když zadání nejde vyložit (dvě rozumné možnosti s jiným výsledkem), a pak se zeptat jednou, souhrnně, ne po částech. Výjimka: trvalé mazání dat (Trvale odstranit, mazání souborů) vždy s potvrzením – do koše jdou jen duplicitní karty z Importu Aspire, ne vyprodané karty (viz Vyprodané karty).
- **Claude pracující pro Ondru** nastavení BSADMIN (definice importů, roboti, automatické úlohy, stylesheety a CSS, Záhlaví/Zápatí, Nastavení aplikace) **nemění vůbec** – když něco nefunguje, popíše problém a předá ho Tomášovi („Otíkovi“).
- **Definici „4K - univerzální“ a roboty Importy neměnit bez důvodu** – Tomášův Claude je smí upravit, když tím něco opravuje nebo zrychluje, a napíše proč. Přepínání aktivních polí v ní rozbije import všem (27. 11. 2026).
- Ruční CSV import v BSADMIN se nedělá (výjimka: loopback importy, které spouští Tomášův Claude). Když složka Importy na něco nestačí, napsat to Tomášovi, ne obcházet.

## Co web zobrazuje a odkud to bere (detail produktu)
- **Produkt s variantami (velikosti):** stránka webu je **master** (kód obvykle `00` + ID z URL, p70133 → 0070133). Z masteru se zobrazuje Název CZ (H1), Krátký popis, 1. Eshop popis (záložka Popis) a **3. Eshop popis (záložka Tabulka velikostí)**. Texty variant se na stránce masteru nezobrazují.
- Proto se každý text importuje na master I na všechny varianty (varianty mají vlastní záznamy pro vyhledávání a feedy). Pravidlo se nemění: master i všechny varianty, vždy (popis, krátký popis, názvy, geometrie, velikosti). Když na webu chybí nový text, zkontrolovat nejdřív řádek masteru v CSV a to, jestli už proběhla synchronizace.
- **Výpis kategorie** bere Název krátký CZ. Galerie (pole Obrázky) se dává na varianty a master ji převezme – platí jen pro fotky.
- Změna je na webu až po robotu Synchronizace zásob (asi každých 30 min). Kontrolovat na webu, ne v BSADMIN.
- Kódy masteru i variant brát z exportu Zásob v BSADMIN (viz skill popisy-produktu, krok 1), ne z webu.

Podklady jsou ve firemním OneDrive `Pomocnik\Podklady pro Claude`, na počítači KANCL v `D:\User\OneDrive - 4 KLUCI OD KOL s.r.o\Pomocnik\Podklady pro Claude` (stará složka `4 KLUCI OD KOL\AI` od 19. 11. 2026 neexistuje):
- 01 Logo
- 02 Font
- 03 Barvy a styl
- 04 Fotky
- 08 Katalogy dodavatelů (Whyte 2026 Retail Manual)
- 09 Castelli

## Obecná pravidla

- **Komunikace.** Uživateli vykat a mluvit česky. Říká mi „Otík“.
- **Schvalování:** viz „Kdo co smí“ nahoře. Tomášův Claude se neptá, dělá a posílá přehled. Import Aspire neměnit.
- **Zadání CSV.** Ke každému CSV pro BSADMIN vždy napsat, které sloupce se importují a na která pole.
- **Čekání.** Čas, kdy běží synchronizace, využít na jinou práci a výsledek zkontrolovat později. Robot (synchronizace) se spouští každých 30 minut (interval mezi běhy, ne délka běhu) – změny jsou na webu až po dalším běhu.
- **Kontroly webu.** Kontrolovat bez umělého zpomalování. Seznamy karet ale zjišťovat z exportu v BSADMIN, ne hromadným procházením webu (to už způsobilo chyby 503/504).
- **Zásada.** „Méně je více“: web má být přehledný a jednoduchý.
- **Doprava zdarma od 3 000 Kč** (od 21. 11. 2026, ČR i SK, všichni dopravci). Starší texty s „2 500 Kč“ jsou chybné – v SEO popisech kategorií, textech i popisech uvádět jen 3 000 Kč. Kde hranice na webu je (kontrola 11. 12. 2026, při další změně upravit všude): SEO Popis kategorií (48 kategorií, Editor kategorií → SEO), SEO úvodní stránky (Uživatelský obsah → Popis), stylesheet „4K – Nový detail produktu“ („nad … Kč zdarma“), obchodní podmínky (op-v5) a ceny dopravy v košíku. Texty kategorií, ostatní stránky ani popisy produktů ji neuvádějí.
- **Nulová cena = nikdy na web.** Karta s nulovou prodejní cenou nesmí mít zapnutý Internet. Před každým hromadným zapnutím Internetu zkontrolovat stk:sellingPrice a karty s cenou 0 vynechat.
- **Robot Aspire a nulová MOC** (29. 11. 2026). Prodejní cenu zapisuje definice importu „Aspire Products“ (Správce importů → Mapování cen → Prodejní, Matematický filtr; editor přes „…“ u Typu filtru, text ve sloupci Sloupec přímo editovat nejde). Vzorec: `Pokud(JeRovno(Cislo(Sortiment__DoporucenaMoc), 0), Pokud(JeRovno(Cislo(_cena_prodejni), 0), Zaokrouhlit((Cislo(Sortiment__Cena) * (Cislo(DanProcento) / 100 + 1)) * 1.5, 1), _cena_prodejni), Sortiment__DoporucenaMoc)` = když Aspire nemá MOC, nechá cenu z karty; jen když je i ta 0, dopočítá Vše50 (nákupní × 1,5 s DPH). Otestováno tlačítkem Test (_cena_prodejni 1234 → 1234). Lokální proměnné karty začínají podtržítkem: _cena_bezna, _cena_fam, _cena_min, _cena_prodejni, _neaktualizovatCeny, _nazevPohodaCZ, _popisEshopCZ… Seznam se ukáže v editoru vzorce po načtení náhledu dat z webu (např. definice LevelSport – POC, Zdroj dat z webu) a posunutí posuvníku dole v náhledu doprava. Soubor aspire.xml (C:\IPODNIK\BSSHOP\Importy) uživatel ve vzdálené ploše otevřít nemůže (chybí oprávnění). Ostatní roboti Aspire ceny nemapují.
- **Roboti Aspire párují podle kódu, ne podle EAN** (13. 12. 2026, schválil Tomáš). Definice „Aspire Products“, „Aspire Availability“ a „Aspire - stažení obrázků pro eshop produkty“ mají Párovat podle = Kód. Kód karty = číslo Aspire + „-velikost“ (bez „-Uni“); výraz pole Kód ve všech třech definicích: `Nahradit(Pokud(JePrazdne(Sortiment__OznX1), GetNodeInnerText(Node_, "../../Id/KarCislo", ""), GetNodeInnerText(Node_, "../../Id/KarCislo", "") + "-" + Sortiment__OznX1), "-Uni", "")`. Vstupní filtr `JePrazdne(Sortiment__CarKod)` je zrušen, takže robot zakládá i položky bez EAN (náhradní díly, kolekce „Nestandardní zboží“). U Products má pole EAN Přepis = Nikdy a Mazání = Nikdy (EAN z feedu se zapíše jen nové kartě nebo kartě bez EAN); u Availability a obrázků je mapování EAN vypnuté.
  - Robot vidí jen karty s dodavatelem ASPIRE SPORTS (adresář id 2) ve SKLAD a v koši. Karta se správným kódem, ale bez tohoto dodavatele se nespáruje a robot vedle ní založí novou – takové kartě nastavit dodavatele (`stk:supplier/typ:id 2`).
  - Kód karty Aspire neměnit. Karta s jiným kódem vypadne z párování: robot ji přestane aktualizovat a dostupnost u dodavatele má 0. Kód s X na konci = záměrně odstavená karta ke kontrole na prodejně.
  - Kód masteru (karta typu text) robot produktů přepisuje podle feedu – přejmenování masteru nevydrží.
  - Aspire má někdy dvě čísla se stejným EAN (jiná země výroby) – každé číslo má svou kartu.
  - Jednovelikostní zboží s masterem má stejný kód na kartě i na masteru; robot dostupnosti pak spáruje master a kartu přeskočí (13. 12. šlo o 6 karet se stavem 0 bez Internetu). Řešení = vstupní filtr pro lokální, který mastery vynechá – zatím neuděláno.
  - Nové karty vznikají v `SKLAD/!Importy/Import Aspire/…` s vypnutým Internetem (první běh 13. 12.: 709 karet, hlavně díly RockShox, Whyte, Mavic, Cannondale).
  - Před přepnutím se trvale smazalo 884 zdvojených karet z koše a 421 prázdných kopií ze SKLAD; zálohy plných dat jsou v `D:\Pomocnik\stav\zaloha_kos`.
  - **Zkouška změny definice bez zápisu:** kopie definice přes „Uložit do schránky“ → „Přidat ze schránky“, pak Import → Druh ceníku → Načíst data → Zdroj dat ze souboru a Export zobrazených produktů (xlsx). Jako soubor poslouží feed z KANCL `Ceníky\Aspire\Aspire_katalog.xml` s kořenem přejmenovaným z `Katalog1Response` na `KompletniKatalogResponse`. Stav „Rozdílná“ má v náhledu skoro každá karta, o rozdílu v dostupnosti nic neříká; dostupnost ověřovat na webu na stránce -p<ID> po Synchronizaci zásob.
- **Hromadné zapnutí Internetu.** Nikdy nezapínat celý výběr značky naslepo. Zapnout jen karty, které jsou skladem u nás nebo u dodavatele a mají cenu a fotku. Staré vyprodané modely (např. kola 2020–2022) nechat vypnuté. Ověřeno 28.–29. 11. 2026: balík 510 karet Cannondale poslal na web 338 vyprodaných karet a 11 s nulovou cenou.
- **Vyprodané karty** (30. 11. 2026, mění dřívější postup). Karty vyprodané u nás i u dodavatele (sklad 0, dodavatel 0) **nedávat do koše a nemazat** – dodavatel je může doskladnit (Tomáš: „Co když dodavatel pak doskladní?“). Zůstávají na webu, jak jsou, Internet se nevypíná, web je ukazuje jako „Není skladem“. Do koše smí jen duplicitní karty z Importu Aspire (viz Příprava značky) a karty, o kterých to Tomáš výslovně řekne.
- **Zboží skladem u nás nebo u dodavatele nikdy do koše** (4. 12. 2026, Tomáš: „nesmí dát do koše zboží které je skladem u nás nebo u dodavatele“). U duplicitní karty z feedu dodavatele smí z webu zmizet jen velikosti, které už má naše karta; velikosti, které má jen karta z feedu, na webu zůstávají (např. Fizik Vento Vega).
- **Nulový sklad** (náš ani dodavatele) neznamená, že výrobek skončil.
- **Sklad TEST** obsahuje testovací kusy, které půjčujeme zákazníkům (hlavně sedla, ale i jiné zboží – např. bunda 7MESH Freeflow XL, karta 57427). Mají stejný kód jako prodejní karta.
- **Stejný kód na více kartách.** Kód bývá ve skladě SKLAD, KOMIS, SERVIS, TEST, Cyklospeci i Import. Import přes „4K - univerzální“ zapíše do všech těchto karet (viz Importy → Zdvojené karty). Přejmenování platí pro všechny karty. Kopie v „Koš-sklad“ se neřeší.
- **Okna na KANCL – vždy přes skript `okna.ps1` (4. 12. 2026, platí pro všechny chaty a úkoly).** Screenshot computer use ukazuje jen udělené aplikace, ostatní okna maskuje – proto Claude nevidí minimalizovanou relaci ani okna, která blokují kliky, a opakovaně otevíral nová okna vzdálené plochy. Řešení: okna zjišťovat a přepínat přes pomocníka (nástroj `KANCL … powershell`, běží v Tomášově relaci a vidí všechna okna), ne podle screenshotu.
  - **Před každou prací na obrazovce KANCL** (BSADMIN, Pohoda, cokoli ve vzdálené ploše) spustit přes pomocníka: `& 'D:\Pomocnik\okna.ps1' -Akce Relace`. Skript najde relaci 4KLOK, zavře přebytečná prázdná okna „Připojení ke vzdálené ploše“, minimalizuje vše ostatní (Claude, Chrome, Sticky Password, Terminál…) a relaci dá maximalizovanou dopředu. Výsledek „relace 4KLOK vpredu: True“ → teprve pak screenshot a kliky. Spustit znovu, kdykoli se klik odmítne nebo je vpředu něco jiného.
  - **Kód 2 / „RELACE 4KLOK NEBEZI“** = relace opravdu neběží → jednou otevřít Připojení ke vzdálené ploše (mstsc) a připojit se. Jinak **nikdy** `open_application` u mstsc ani jiné běžící aplikace.
  - Přehled oken: `-Akce Seznam` (proces, titulek, minimalizované, vpředu). Úklid bez přepnutí: `-Akce Uklid`.
  - Zamrzlá relace (obraz i hodiny stojí): okno relace zavřít a otevřít znovu (pokyn Tomáše 29. 11. 2026). Okna na KANCL smí Claude kdykoli sám minimalizovat nebo zavřít, na nic se neptá.
  - Uvnitř serveru mezi programy (BSADMIN, Pohoda) přepínat kliknutím na jejich ikonu v liště serveru dole; než něco spustím, podívat se, jestli už neběží.
- **Ikony kategorií** (Editor kategorií → záložka Ikony): ikona pro Horní menu a Výpis kategorií, 200 × 200 px JPG, produkt na bílém pozadí. Soubor dát do Pomocnik\Fotky\Kategorie (robot Fotky-FTP ho do 5 min nahraje do Obrázky/Eshop/Kategorie), pak v Ikony vybrat slot → „…“ → soubor na FTP → OK. Ruční zápis cesty se neuloží.
- **Text do vzdálené plochy** se vkládá přes schránku: na Macu Cmd+C, ve Windows Ctrl+C, na serveru vždy Ctrl+V. Při ovládání počítače: zapsat text do schránky Macu a ve Windows App vložit Cmd+V (funguje, ověřeno 16. 11. 2026). Psaní po znacích je pomalé a dlouhá pole se zasekávají.
- **Ovládání z KANCL (Připojení ke vzdálené ploše, 19. 11. 2026).** Text s diakritikou se při psaní posílá přes schránku a vzdálená plocha může vložit starý obsah schránky serveru (stalo se: do názvu se vložil celý popis). Do polí psát jen ASCII (bez háčků, „-“ místo „–“) a po vložení vždy zkontrolovat. Obsah z jedné karty do druhé kopírovat uvnitř serveru (Ctrl+A, Ctrl+C v editoru kódu, Ctrl+V v cílové kartě).
- **Licence BSADMIN.** Najednou běží jen omezený počet instancí. Hláška „Je spuštěno příliš mnoho instancí aplikace BSADMIN“ (uvádí uživatele, např. 4KPavlO, 4KKrcalS) → požádat uživatele, ať jednu zavře. Po práci BSADMIN vždy zavřít. Přihlášení Ota Hliník je bez hesla (jen OK).
- **Spuštění BSADMIN na serveru:** vyhledávání v liště vzdálené plochy → „BSADMIN SQL“ → Enter.
- **Složka Pomocnik na serveru.** Ve Windows App (připojení 4K – Šárka, Folders) je přesměrovaná firemní OneDrive složka Pomocnik, čtení i zápis. Na serveru je jako `\\tsclient\Pomocnik` (Tento počítač → „Pomocnik na Tomas-MacBook“). CSV k importu a exporty z BSADMIN se ukládají přímo tam. Funguje jen v relaci připojené z jeho Macu.
- **Export z BSADMIN.** V Zásobách pravé tlačítko → „Export zobrazených produktů“. Soubor se uloží do Stažených na serveru. Odtud se přenese přes sdílenou schránku nebo složku vzdálené plochy.
- **Návody.** Příkazy a postupy psát pro Mac i Windows (kolega používá Windows).

## Příprava značky z feedu Aspire (výběr kategorií klikáním)

**Před každou značkou přečíst `priprava-znacky.md` (ve složce tohoto skillu)** – celý postup krok za krokem, jak se s Tomášem dorozumíváme, osvědčené kroky v BSADMIN a mServeru a **Deník poučení**. Po každé značce nebo opravě od Tomáše do deníku dopsat nové poučení (datum, co se stalo, jak to dělat příště) a obecné pravidlo propsat do postupu; pak commit a push skillu. Barevné „Varianty (N)“ na webu nedělá BSADMIN, ale náš noční index vyhledávání (repo eshop-4K, `web/hledani/build_index.py`, `SKUPINY_NE` = Výživa, Dárkové). Varianty umí i rozměr v názvu („42 mm“ – délky ventilků, šířky sedel, pásek): na detailu tlačítka rozměru a pod nimi barvy. **U karet z feedu Aspire nezakládat mastery pro délky/rozměry** – robot importu Aspire je ruší (Peaty's: mastery 0191229–53 z 30. 11. zmizely 1. 12., Fast Flow už dřív); délky řeší Varianty. Index se obnovuje v noci a v 10:17, 13:17, 16:17 (audit 1. 12. 2026).

Když Tomáš řekne „připrav značku X“ (Zipp, Cannondale…), nevypisuje kategorie ručně:
1. **Strom kategorií značky** z `SKLAD/!Importy/Import Aspire/<ZNAČKA …>` přes mServer (listStock podle storage): u každé kategorie počet karet, skladem u nás, s cenou a 3 ukázkové názvy.
2. **Stránka „Výběr kategorií z feedu“** (artifact https://claude.ai/artifact/RUNGd6k18ATivxWR3AGr8t, data vložená v HTML jako `DATA`, publikovat s `capabilities: {db:{}, user:{}}`). U každé kategorie Na web / Jen opravit / Nechat, nahoře pravidlo zapnutí (jen skladem / s cenou / vše), pole na poznámku. Pro novou značku vyměnit `DATA` a stránku znovu publikovat na stejnou adresu.
3. Po jeho „hotovo“ přečíst volby: ArtifactData list kolekce `vybery` (dokument = značka malými písmeny).
4. **Doplňující otázky klikáním (AskUserQuestion)** jen na to, co z výběru nevyplývá. Například: nic z kategorie není skladem u nás, kategorie je teď na webu vypnutá, jaké opravy názvů udělat.
5. **Provedení:** karty „Na web“ přesunout do existujících kategorií webu (SKLAD/Eshop/…, najít podle historických karet stejného typu) a zapnout Internet jedním mServer update (`stk:storage/typ:ids` + `stk:isInternet`). Nulová cena nikdy na web (Vše50). Vypnutou kategorii zapnout v BSADMIN (Nahrávat na eshop), spustit robota Aspire – stažení obrázků a ověřit na webu.
   - Kam s kartou: kategorii webu ověřit na webu (stránka kategorie musí existovat), ne jen podle stromu v Pohodě – šedé členění v BSADMIN je vypnuté. Podsedlové brašny jsou u nás **kapsičky** (`Příslušenství/Kapsičky a brašny/Kapsičky`, typ v názvu „kapsička“); `Příslušenství/Brašny` (ID 336) je vypnutá. Rámové sady jsou na webu u kol v kategorii modelu (např. Jízdní kola → Cannondale SuperSix), samostatná kategorie Komponenty/Rámy se nepoužívá (smazána 29. 11. 2026). Světla (od 4. 12. 2026 podle Schindleru): `Příslušenství/Světla/` Blikačky přední 3041, Blikačky zadní 3042, Sady blikaček 3043, Světla přední 3044 (silná světla, lm/Exposure/PRO), Světla pro elektrokola 3045, Příslušenství ke světlům 3046 (držáky, gumičky, kabely); přímo do Světla (146) nic. Čelovky = Bikepacking/Vybavební/Čelovky 2150. Batohy (od 6. 12. 2026, Osprey): pod `Příslušenství/Batohy` (144) jsou Batohy 1299 (cyklobatohy a hydratační vesty), Ledvinky 1300, Rezervoáry a díly 149, Městské batohy 3055, Cestovní batohy 3056, Cestovní tašky 3057, Běžecké vesty 3058 (i bederní pásy), Doplňky k batohům 3059 (pláštěnky na batoh, organizéry, kosmetické tašky); voděodolné vaky = Bikepacking/Brašny a vaky 2141. Láhve = `Příslušenství/Bidony`, odpružené vidlice = `Komponenty/Odpružené vidlice` (zapnuto 29. 11. 2026, ikona Kategorie/odpruzene-vidlice.jpg).
   - Zkušenosti z 29. 11. 2026: v Aspire jsou mastery typ karty „text“, varianty „card“ (kód varianty = kód masteru + velikost) – zapínat Internet i masterům. Ve feedu bývají duplicitní karty se stejným kódem a starší verze stejného produktu (Uvex React 00092175–77) – na web jen jednu. Jak to děláme (vzor Uvex): naše karta je v kategorii e-shopu s Internetem; duplicitní karta z feedu se stejným kódem zůstává v !Importy/Import Aspire, Internet vypnutý, NEseskupená pod masterem. Duplicitní karty z importu (feed, 0 ks) smí Claude rovnou poslat do koše (Tomáš 29. 11. 2026: „Ty co jsou z Importu smazat můžeš“) – BSADMIN Zásoby → označit → pravé tlačítko → Přesunout do koše. **Pozor (4. 12. 2026): do koše nikdy nesmí zboží, které je skladem u nás nebo u dodavatele.** Duplicitní karta z feedu jde do koše jen ve velikostech/variantách, které už má naše karta. Velikosti, které naše karta nemá (např. Fizik Vento Vega: naše 42–45, Aspire 36–48), se z feedu přesunou do naší kategorie (mServer stk:storage + isInternet) a seskupí pod náš master – jinak z webu zmizí. Seskupení: nejdřív u karet z feedu „Oddělit položky“ a uložit, pak označit náš master + všechny varianty → Seskupit položky → uložit; kdyby se tím skupina rozpadla, totéž zopakovat (stalo se 4. 12.). Obchodnický materiál (POS stojany, „12 colours mixed“, kartony bombiček) a merch na web nedávat. `typ:ids` storage ve filtru listStock bere i složky se stejným začátkem názvu (UVEX zahrne UVEX Focus a UVEX ZIMNÍ) – počítat po složkách.
   - Uvex: městské a univerzální helmy (City i-vo 2, City Stride, Stride, Stride Visor, i-vo 2, i-volute – u Uvex „All-round, City, Commuting“) na web nejdou (Tomáš 29. 11. 2026). Typ helmy brát z webu Uvex (pole použití), ne odhadem; každý typ má svou kategorii – univerzální helma nepatří do silničních. Kategorie: Silniční helmy/Silniční helmy Uvex, MTB helmy/MTB helmy Uvex, Dětské helmy/Uvex, Brýle/Brýle UVEX/(Klasická pevná skla | Fotochromatická skla = V | Výměnná skla = Set).
   - Zdroje textů: peatys.com/products/<handle>.json (curl), uvex-sports.com stránky produktů (curl, URL najít vyhledáváním).
   - **Fotky galerie u karet z feedu Aspire** se načtou až po zapnutí Internetu: pak spustit robota Aspire – stažení obrázků (2. fronta) a po něm Synchronizaci zásob.
6. **„Jen opravit“ (závazně od 10. 12. 2026, Tomáš, pro VŠECHNY značky a všechny feedy):** karty z feedu se **založí (naimportují) do !Importy/<dodavatel>** s vypnutým Internetem a opraví se jim **jen název** podle našich pravidel. Na web nejdou (žádné popisy, fotky, Internet). „Nechat“ = nic se nezakládá ani neopravuje. „Na web“ = kompletní příprava a Internet. Zpětně se dřívější výběry nepřepočítávají (např. značky Cyklospeciality, které 6. 12. předvyplnil Claude). Pozor: Claude nesmí sám předvyplňovat „Jen opravit“ – předvolba je vždy „Nechat“, volbu dělá Tomáš.

## Zavedení nové značky nebo kategorie – povinný kontrolní seznam

Platí pro každé větší zavedení (nová značka, přestavba kategorií, stovky karet – např. zapletená kola Mavic/Zipp 11/2026). Na začátku si seznam vypsat jako úkoly. Hotovo je až tehdy, když je každý bod splněný a ověřený na webu, nebo výslovně odložený s důvodem. Uživateli vždy předat celý stav seznamu, ne jen hotovou část. Tomášův Claude rozhoduje sám podle zvyklostí webu (historické karty a kategorie) a nečeká na OK.

1. **Struktura kategorií:** navrhnout podle existujících kategorií webu a rovnou založit; strom poslat v přehledu.
2. **Nahrávat na eshop** u každé nové kategorie (BSADMIN → Zásoby) – bez toho kategorie na webu není. Úkol se seznamem kategorií do Todoistu.
3. **Názvy karet** podle pravidel (typ – značka – model – …), bez roku. V Pohodě i v BSADMIN (Název krátký CZ, Název CZ) – CSV názvů patří do importního úkolu.
4. **Internet:** zapnout u všech karet značky, které jsou kompletní (popis, fotky, parametry, master), mimo skladu TEST a koše. Před tím si aktuální stav karet vytáhnout z Pohody (mServer listStock celé značky), ne ze starého exportu.
5. **Mastery a varianty:** co se seskupí (přední/zadní/sada, velikosti, barvy). Tomášův Claude mastery zakládá sám (Seskupit položky v BSADMIN).
6. **Parametry:** vyplnit všechny hodnoty, které známe – i ty, které už jsou v popisu (hmotnost…). Jednotné hodnoty.
7. **Parametrický filtr:** zapnout v každé nové kategorii (Editor kategorií → Obsah na stránce) a vybrat parametry.
8. **„Zobrazit produkty“** u kategorií, které mají karty i podkategorie.
9. **Popisy produktů:** podle skillu popisy-produktu, včetně kontroly obsahu (fotky po modelech, všechny obrázky dostupné na CDN, kontakt, O značce). Kód masteru i variant.
10. **Krátký popis a Klíčová slova pro hledání** v CSV.
11. **Text kategorie a SEO** (titulek, meta popis) – hlavní kategorie, značky a řady, u ostatních aspoň titulek a meta popis.
12. **Video výrobce**, pokud ho má k většině produktů (jinak vynechat).
13. **Kontrola na webu po synchronizaci:** drobečková navigace (chyba Archiv), sitemap, filtr, mobil.
14. **GPSR (výrobce / odpovědná osoba v EU):** blok pod popisem se řídí značkou (skript `4K-specifikace-uklid.txt`, objekt `ZNACKY`), ne kartou. U nové značky doplnit výrobce (název, adresa, e-mail nebo kontaktní stránka) a u výrobce mimo EU odpovědnou osobu = dovozce, od kterého nakupujeme, do tabulky „GPSR – výrobci a odpovědné osoby“ (https://claude.ai/artifact/LrWGd9Zp2MfUMEdpfv6s8V) i do skriptu. Karty z Aspire s řádkem „GPSR kontakt v EU“ se nemění.

## Karty, mastery, seskupení

- **Starý design ve slevě nepatří do Variant** (6. 12. 2026): Giro změnilo logo – zlevněná karta se starým logem se v barevných „Varianty (N)“ neseskupuje s novými barvami (Giro Cielo MIPS: nová Black jen s novou White). Obdobně u jiných značek po změně designu.
- **Kdy master.** Jen u produktů s více variantami – zpravidla velikosti. Ne u karet z feedu Aspire (robot master zruší) – tam velikost/délku ukážou naše Varianty. Barevné verze (např. kryty Peak Design) jsou samostatné produkty bez masteru (26. 11. 2026).
- **Tvorba masteru – CSV `mastery…csv` (od 10. 12. 2026, ověřeno).** Mastery se už neklikají: do `Pomocnik\Fotky\Importy` uložit `mastery-<kdo>-<co>.csv` s hlavičkou přesně `"Kod";"Skupina"` – řádek pro každou variantu (velikost), `Skupina` = libovolný stejný text pro všechny velikosti jednoho produktu (např. `M-ISADORE-SIG-LIGHT-SOCKS-BLACK`; jiná barva = jiná skupina). Fronta KANCL ho nahraje jako `mastery.csv`, robot BSADMIN „Automaticky import - 4K mastery (FTP Importy)“ (Id 97, úloha „Automaticky import 4K mastery (FTP Importy)“, každých 5 min, fronta 2, definice **4K - mastery**) zapíše Skupinu do pole Text (PN) DE (= Text 2, v Pohodě `foreignNameComplement2`) a karty se stejnou hodnotou seskupí pod nový master (typ text, kód `0`+ID, ve stejné kategorii jako varianty). Nový master má od BSADMIN prázdný název, cenu 0 a zapnutý Internet – to hned opraví `D:\Pomocnik\mastery-dokonci.ps1` (volá ho nahraj-fotky.ps1 4 min po nahrání a pak každých 5 min, log `logy\mastery_RRRR-MM.log`, řádek „Dokončen master <ID> '<název>' cena … Internet …“): název = společný začátek názvů variant (bez velikosti), cena = nejnižší cena varianty, Internet jen když ho má některá varianta a cena > 0. Soubor drží na FTP 20 min (fronta 2 bývá obsazená). Celkem ~5–10 min. Kontrola: log mastery + BSADMIN Zásoby → Master/Varianty (ID masteru), Id Virtuální variant = ID masteru. Pak importovat popisy na master (Kod = kód masteru) jako vždy. Ověřeno na Isadore ponožkách (master 193425 ručně, 193426 robotem). Nepoužívat pro karty z feedu Aspire (Text 2 přepisuje jejich robot) a pro karty, které už pod masterem jsou (CSV jen pro karty bez masteru; přidání ke stávajícímu masteru zatím ručně, viz níže). Ruční seskupení v BSADMIN (Označit karty → **Seskupit položky** → uložit) jen výjimečně.
- **Přidání karet k existujícímu masteru.** Označit existující master (i se skupinou) a nové karty → Seskupit. Jinak vznikne nový master.
- **Checkbox Internet** je v detailu karty (záložka Hlavní, dole), ne v gridu.
- **Importy textu jdou do masteru I do všech variant.** Popis, krátký popis, názvy i tabulka velikostí: CSV obsahuje řádek pro kód masteru a řádek pro každou variantu, všechny se stejným textem (názvy variant s velikostí). Master si text z variant NEPřevezme a stránka webu často zobrazuje právě master (18. 11. 2026: Topstone Carbon 1 Lefty AXS zůstal bez videa, protože v CSV byla jen varianta 00100033-54). Platí i obráceně: jen master nestačí, varianty mají vlastní stránky.
- **Chyba s kategorií Archiv.** Po seskupení někdy master spadne do „Sklad pro vyřazené produkty\Archiv“. Na webu pak chybí drobečková navigace a master není v sitemapě. Oprava: v Zásobách přetáhnout master do stejné kategorie jako varianty a zkontrolovat, že Umístění ukazuje [hlavní karta].
- **Výběr velikosti.** Když varianta nemá parametr Velikost (nebo ho má jinak než ostatní), web místo výběru velikosti ukáže seznam celých názvů.
- **„Související produkty“** nepoužíváme.
- **Nové karty z feedů** padají do Import / !Importy. Popis připravit dřív, než je kolega přesune na e-shop.
- **Fotky galerie (pole Obrázky)** se dávají na varianty, master je převezme. To platí JEN pro fotky galerie, ne pro texty (viz výše).

### Filtry

SQL filtr v BSADMIN vyžaduje celý dotaz, který vrací ID:

```
SELECT ID FROM SKz WHERE IDS IN ('kód1','kód2')
```

- `AND IObchod=1` vyfiltruje jen internetové karty.
- **Hledání textu v popisech** (11. 12. 2026): `Popis2` = 1. Eshop popis (am4k/wo4k), `Popis` = popis z Pohody. Vždy s binárním porovnáním a bez zámků, pak doběhne za pár sekund: `SELECT ID FROM SKz WITH (NOLOCK) WHERE IObchod=1 AND CAST(Popis2 AS nvarchar(max)) COLLATE Latin1_General_BIN2 LIKE N'%hledaný text%'`. BIN2 rozlišuje velká a malá písmena, `_` = jeden libovolný znak (i nezlomitelná mezera). Bez `COLLATE … BIN2` běží LIKE přes popisy minuty: 11. 12. první pokus skončil deadlockem se synchronizací, druhý shodil BSADMIN a ve stejnou chvíli se zastavila služba robotů BSSHOP (souvislost neověřená). Přes mServer takové hledání nepouštět – vypršelo po 15 min a zablokovalo frontu. Výsledek ověřit na webu: shody bývají i kódy výrobce a názvy souborů (ETB00220500, sportful-1121500).
- V Pohodě (Vlastnosti dotazu) se píše `SKz.IDS IN ('…')`.
- Textový filtr v Zásobách: Editovat filtr → záložka Text (tlačítko často potřebuje dvě kliknutí). Příklady:
  - `[Id] In (…)`
  - `[Výrobce] Like '%Castelli%'`
  - `[Stav zásob] = 0`
  - `[Rezervováno] = 0`

### Postup: vyřazení do koše

Používá se jen pro duplicitní karty z Importu Aspire a karty, které Tomáš výslovně určí – **ne pro vyprodané karty** (viz Obecná pravidla → Vyprodané karty).

Staré duplicitní karty (např. mrtvé karty Fizik z Progressu) jdou do koše jen tehdy, když nemají sklad a letos na nich nebyl žádný skladový pohyb (Tomáš 30. 11. 2026).

1. Vyfiltrovat karty, které jsou na e-shopu a nemají skladem žádnou velikost. Vynechat karty s rezervací a karty z předobjednávky. Ověřit, že kód není skladem v jiném skladě.
2. Označit první řádek, pak Ctrl+Shift+End → modrý koš „Přesunout do koše“ → Ano.
3. **Uložit disketou** úplně nahoře. Bez uložení se nic nepřesune.
4. Kontrola: ve stromu vyhledat „Koš“ a porovnat počet řádků.

Na co dát pozor:
- Nikdy nepoužívat „Trvale odstranit“ ani červený křížek.
- V mřížce nemačkat Esc. Zruší filtr i neuložené změny.
- Obnovení: v Koši pravé tlačítko → „Obnovit do původního umístění“ a pak uložit.
- Varianty v !Importy nechat být.

## Názvy karet

- **Tři pole.** Web bere **Název krátký CZ** ve výpisu a **Název CZ** na detailu. Název z Pohody použije jen tehdy, když jsou obě prázdná. Při přejmenování proto změnit všechna tři: Název POHODA CZ, Název krátký CZ a Název CZ. CSV import názvů je v UTF-8.
- **Pořadí slov.** **typ – značka – model – barva – velikost**.
- **Bez roku.** Roky byly v názvech jen kvůli Heurece. U helem a kol je odstranit, nové karty rok nemají.
- **Kontrola při zpracování zboží.** Názvy vždy zkontrolovat a opravit, i u karet z feedů (koš, !Importy mají název bez typu).
- **Vzor:** „helma POC Kortal Race MIPS Hydrogen White/Uranium Black Matt M/L“, „vesta POC M's Enthral Gilet Uranium Black S“, „duše Mitas AV35 14x1,50-2,10“. Typ malými, ZNAČKA velkými.
- **Typy:** helma, dětská helma, lyžařská helma, brýle, lyžařské brýle, vesta, chránič páteře, čepice…
- **Velikosti z feedu:** MLG → M/L, XSS → XS/S, XLX → XL/XXL, SML → S, LXL → L/XL, ONE → vynechat.
- **Nejdřív se podívat na historické karty.** Než navrhneš nebo změníš název, podívej se na už vytvořené karty stejného typu a značky (na webu nebo v exportu BSADMIN) a drž se zavedené zvyklosti. Zavedené názvy nepřejmenovávat.
- **Jen údaje od dodavatele** (28. 11. 2026). Název obsahuje jen to, co uvádí dodavatel; nic dopočítaného ani převedeného (např. žádné palce přepočtené na mm, když je dodavatel neuvádí).
- **Název začíná tím, čím věc opravdu je** (Tomáš 13. 12. 2026), ne hromadnou předponou převzatou z kategorie feedu. Hlavně náhradní díly pojmenovat podle skutečného dílu; když není jasné, co díl je, podívat se do zahraničních obchodů (R2-bike, Bike24, bike-components).
- **Náhradní díly** mají v názvu vždy kód dílu.
- **Pláště: velikost také na konci** (14. 12. 2026). Stávající karty plášťů s rozměrem hned za modelem jsou chyba (správně jen Silca) – opravit na celém e-shopu.
- **SRAM z Aspire** (30. 11. 2026): kód dílu SRAM (např. 00.6118.738.015) v názvu karty vždy zůstává, hlavně u náhradních dílů. Značka se píše **„Sram“** jako na webu (ne SRAM). Zatím se SRAM jen opravuje (názvy); co ze SRAM půjde na web, rozhodne Tomáš později.
- **Barva v názvu podle typu zboží:**
  - **kola:** kód barvy výrobce, jak přijde z feedu (např. „kolo Cannondale Mavaro 1 DTE“, „kolo Cannondale FlyingV 1 SLV“). Nikdy ho nepřevádět na název barvy, zákazníci hledají kolo podle kódu.
  - **oblečení a ostatní:** anglický název barvy, jak ho používá výrobce nebo dovozce (např. „Uranium Black“).
  - Zavedené barvy u existujících karet nikdy nepřejmenovávat.
- **Model** anglicky, jak ho používá výrobce nebo dovozce. Názvy LAKE:
  - pánské: `tretry LAKE <model> <barva> <NARROW|REGULAR|WIDE> <velikost>`
  - dámské: `dámské tretry LAKE CX333 Women <barva> <velikost>`
  - master bez velikosti
- **AMFLOW.** „AM…“ u KROSS je značka **AMFLOW**, nikdy ne KROSS. Název `kolo AMFLOW <model> <kolo> <barva> <velikost>`, např. „kolo AMFLOW TL Carbon 27,5 béžová S/M“. Kategorie: Elektrokola/Horská celoodpružená/Amflow/PX, PR, TL; Elektrokola/Městská/Amflow/UE (od 17. 11. 2026).
- **POC VPD Air Vest** je „chránič páteře“.
- **Díly tretr Sidi:** `náhradní díl SIDI <číslo dílu> <název dílu od dodavatele>`, např. „náhradní díl SIDI 72 SOFT INSTEP 3 (nártový zapínací systém) white-white“ (1. 12. 2026). Helmy Giro vždy se značkou („helma Giro Cielo MIPS…“).
- **Ložiska a díly (Enduro):** typ výrobku česky, zbytek názvu stejnými hodnotami jako ve filtrech (anglicky). Název technologie výrobce (Maxhit, TorqTite, XD15, Directline…) do názvu patří, lidé podle ní hledají. Technologie se musí vysvětlit i v popisu (vlastní odstavec s obrázkem). Ložiska se jmenují jen „ložisko ENDURO 6903 LLB 17x30x7 mm“, ne „ložisko do náboje“. Jedinou výjimkou je „ložisko do hlavového složení“.
- **Členění ložisek** (od 16. 11. 2026) je podle typu jako u Enduro:
  - Ložiska/: Ložiska do nábojů, Ložiska do odpružení, Jehlová ložiska do tlumičů, Ložiska do hlavového složení, Ložiska do středového složení, Miniaturní ložiska, Sady ložisek do středů, Kuličky, Díly ložisek
  - Středy/: Díly středového složení, Redukce středového složení
  - Nářadí/: Nářadí na ložiska a středy
- **URL** je název + `-p{ID}`. Přejmenování URL změní, ale stará adresa se přesměruje podle ID.
- **Hledací slova** patří do **Klíčová slova pro hledání CZ**. Pole „SEO Klíčová slova CZ“ je jen meta tag.

## Internetové parametry (hodnoty pro web)

Zápis a změna parametrů přes XML a fixace cen: viz skill pohoda. Tady jsou jen pravidla, jak mají hodnoty vypadat kvůli webu.

- **barva, ID 3:** česky, jedna hlavní barva (kvůli filtru).
- **Velikost, ID 5:** u obuvi jen číslo (42,5), jinak velikost jako na kartě (M, S/M, L/XL, Regular).
- **Šířka, ID 52:** seznam Narrow / Regular / Wide.
- **Seznamový parametr:** každá položka musí mít vyplněný Popis. Prázdný popis shodí celou Synchronizaci zásob. Kontrolovat log v Ovládání robotů (řádky Chyba).
- **Nové parametry raději jako textValue.** Stávající parametry (Velikost, Sezóna…) jsou textové a filtry na webu fungují. Textový parametr nemá problém s prázdným Popisem položek seznamu.
- **Popis parametru = popisek na webu.** BSSHOP v tabulce parametrů i ve filtru ukazuje Popis z Pohody, ne název. Do Popisu jen čistý název parametru.
- **Filtr v kategorii se nezapne sám.** Editor kategorií → kategorie → záložka Obsah na stránce → zaškrtnout „Zobrazit parametrický filtr“ → Nastavení parametrů → zaškrtnout „Zobrazit v parametrickém filtru“ u vybraných parametrů → OK. Každá kategorie zvlášť (dělalo se u plášťů i u Enduro). Po nových parametrech v Pohodě: BSADMIN → Internetové parametry → Načíst internetové parametry.
- **Jednotné hodnoty.** Stejná hodnota musí být napsaná stejně (bez překlepů a předpon jako „Material:“), jinak je ve filtru dvakrát.
- **Parametry pro ložiska a díly (Enduro, ID 56–76):** názvy česky, hodnoty anglicky přesně jako ve filtrech na endurobearings.com. Jsou to: Typ ložiska, Vnitřní průměr, Vnější průměr, Šířka ložiska, Materiál, Třída přesnosti (ABEC), Vůle ložiska, Kompatibilní označení, Použití, Osa kliky, Standard středového pouzdra, Typ středového složení, Typ nářadí, Typ dílu, Značka odpružení, Průměr nohou vidlice, Kompatibilita pohonu, Průměr kuliček, Třída kuliček (Grade), Počet zubů, Typ hlavového složení.

## Importy (Správce importů)

- **Excel import na serveru padá, vždy použít CSV.**
- **Všechny textové a datové importy jdou přes JEDNU definici „4K - univerzální“** (od 27. 11. 2026 i automaticky přes složku Importy, robot Id 77). Má aktivních všech 20 polí z tabulky níže, u každého **Mazání = Nikdy**, a zapnuté „Povolit duplicitní záznamy“: prázdná buňka ani chybějící sloupec nic nesmažou (ověřeno: karta 00086479 importovaná jen s Kod+KlicovaSlova si nechala název i popis). Proto stačí poslat Kod + jen sloupce, které se mění.
- **Definici „4K - univerzální“ NIKDY neměnit** – žádné přepínání aktivních polí, žádné Mazání jinak než Nikdy. 27. 11. 2026 v ní jiný chat nechal aktivní jen 3 pole a v „4K - popisy produktů“ přepnul pole tak, že by robot mazal tabulky velikostí; obojí opraveno. Kdo potřebuje jiný import, použije složku Importy (`import-…csv`). Kontrola definice: Správce importů → 4K - univerzální → filtr Aktivní (2 kliky = zaškrtnuté) → musí být 20 řádků, Mazání Nikdy (Hmotnost bez Mazání); v Pokročilém nastavení zaškrtnuté „Povolit duplicitní záznamy“.
- Starou definici „4K - popisy produktů“ (Mazání Výchozí) nepoužívat – aktivní pole bez sloupce v ní zapíše prázdnou hodnotu (16. 11. 2026 tak zmizel název 1 108 kartám Enduro).
- Formát CSV: oddělovač `;`, uvozovky `"`, kódování UTF-8, v 1. řádku názvy sloupců. Názvy sloupců a pole:

| CSV | Pole BSADMIN |
|---|---|
| Kod | Kód |
| Nazev | Název POHODA CZ |
| KratkyNazev | Název krátký CZ |
| DlouhyNazev | Název CZ |
| KratkyPopis | Krátký popis CZ (text pod názvem, nikdy „anotace“) |
| Popis | 1. Eshop popis CZ |
| Geometrie | 2. Eshop popis CZ |
| Velikosti | 3. Eshop popis CZ (záložka Tabulka velikostí) |
| Popis4 | 4. Eshop popis CZ (záložka Specifikace) |
| Popis5 | 5. Eshop popis CZ (záložka „Návod k použití“, od 4. 12. 2026) |
| KlicovaSlova | Klíčová slova pro hledání CZ |
| Obrazky | Obrázky |

- **Název POHODA CZ (Nazev)** jde přes import zpět do Pohody – posílat jen, když se název opravdu mění.
- **Import Obrázků nahradí stávající obrázky.** Při doplňování musí CSV obsahovat i ty, které už na kartě jsou.
- **Zdvojené karty (stejný kód ve SKLAD, TEST, KOMIS, Cyklospeci, Import…):** definice „4K - univerzální“ má od 27. 11. 2026 zapnuté **„Povolit duplicitní záznamy“** (Pokročilé nastavení) – import zapíše do **všech** karet se stejným kódem (ověřeno na 2110-XX-BLK-XL: názvy se zapsaly do varianty ve SKLADU i do testovacího kusu v TEST). Kódy v souboru nevynechávat, nic ručně dorovnávat. Bez této volby import zapsal jen do jedné karty (např. TEST) a ostatní zůstaly bez změny – ruční postup pro takový případ: v Zásobách filtr Kód → otevřít kartu s novým popisem, 1. popis → Zobrazit → Zdrojový kód → Ctrl+A, Ctrl+C → zavřít křížkem → otevřít druhou kartu → Zdrojový kód → Ctrl+A, Ctrl+V → Uložit → zavřít → pravé tlačítko v mřížce → Uložit všechny změny.
- **Velikost CSV.** Soubor 21 MB se nenaimportoval, soubory do 5 MB prošly. Dělit na soubory do 4,5 MB (hranice mezi kartami jednoho masteru).
- **Změna souboru po importu:** opravený soubor vložit do složky Importy znovu pod novým jménem (`import-…csv`).
- **Po importu** se změna na web dostane až robotem (viz Roboti). Ověřit na webu, ne jen v BSADMIN.
- **Kontrola před importem.** (1) Kódy s mezerou nebo tabulátorem: SQL filtr `SELECT ID FROM SKz WHERE CHARINDEX(CHAR(9),IDS)>0` – import kód ořízne a zapíše do duplicitní karty v jiném skladu (24. 11. 2026: 6 chráničů POC; 29 tabulátorů v kódech odstraněno se souhlasem uživatele; po opravě kód ověřit i v Pohodě, BSADMIN změny karet posílá zpět do Pohody). Oprava: v detailu karty pole Kód → End → Backspace → v mřížce pravé tlačítko → Uložit všechny změny. (2) Duplicitní kódy – import je zapíše do všech karet se stejným kódem (Zdvojené karty výše). (3) Podklad z exportu Zásob, ne z webu: master + všechny varianty včetně těch s vypnutým Internetem.
- **Kontrola po importu.** Na webu (viz Import CSV – složka Importy). Při pochybnostech nový export Zásob (stejný filtr `[Id Virtuální] In (…)`) a porovnat s CSV – hlavně Obrázky u všech variant a že se zapsalo do správného Id (ne do kopie ve skladu Import/KOMIS). V náhledu importu (Rozšířený mód) zkontrolovat Id spárovaných karet. Řádky „Obnovené“ = karta v koši/archivu – neoznačovat, import by ji vrátil.
- **Ruční import v BSADMIN** (jen výjimečně, jen Tomášův Claude s OK Tomáše, a nikdy se při něm nemění aktivní pole definic): Import → Druh ceníku → Načíst data → Zdroj dat ze souboru; cesta k počítači uživatele `\\tsclient\C\Users\<uživatel>\Downloads\…`. Dotazy „není výrobce“ / „cena nulová“ jsou jen varování. Kontrola aktivních polí: Správce importů → filtr sloupce Aktivní (2 kliky = jen zaškrtnutá).
- **Pohoda obrázky** jsou v BSADMIN jen pro čtení. Mění se v Pohodě.

### Import CSV bez ručního zásahu – složka Importy (od 27. 11. 2026, fronta od 15:20)
Tak se importuje vše (popisy, názvy, velikosti, geometrie, klíčová slova, SEO…) a zvlášť galerie. Nikdo nemusí BSADMIN otevírat ani být u počítače; funguje to stejně pro Tomáše, Ondru i Clauda.
1. **CSV uložit** do firemního OneDrive `Pomocnik\Fotky\Importy` pod **vlastním jedinečným názvem** – soubory tvoří frontu a zpracují se postupně, takže si nikdo nic nepřepíše:
   | Soubor (začátek názvu) | 1. řádek | Robot zapíše do |
   |---|---|---|
   | `import…csv`, např. `import-ondra-7mesh-velikosti.csv`, `import-otik-20261127-1530.csv` | `"Kod"` jako první + libovolné sloupce z tabulky v oddílu Importy (Nazev, KratkyNazev, DlouhyNazev, KratkyPopis, Popis, Geometrie, Velikosti, Popis4, Popis5, Obrazky, PopisyObrazku, KlicovaSlova, SeoTitulek, SeoPopis, SeoKlicovaSlova, SeoOdkaz, Vyrobce, EAN, Hmotnost) | jen pole, jejichž sloupec v souboru je a buňka není prázdná |
   | `galerie…csv`, např. `galerie-ondra-7mesh.csv` | `"Kod";"Obrazky"` (přesně) | Obrázky (galerie, fotky stáhne z FTP) |
   | `mastery…csv`, např. `mastery-otik-isadore-dresy.csv` | `"Kod";"Skupina"` (přesně) | seskupení pod nový master (Text 2, viz Karty, mastery, seskupení) |
   - **Jména:** začátek `import` / `galerie`, pak kdo a co (`-ondra-`, `-otik-`) a ideálně datum a čas. Existující soubor ve složce nikdy nepřepisovat – když jméno existuje, zvolit jiné. Soubory se slovem „test“ v názvu fronta ignoruje.
   - Soubor s neznámým nebo zdvojeným sloupcem skript nenahraje a přesune do `Importy\Chyby` (log „neplatnou hlavičku“).
   - Kódování UTF-8, oddělovač `;`, vše v uvozovkách, do 4,5 MB (větší data rozdělit do více souborů – fronta je pošle po sobě). Pravidla z oddílu Importy platí dál: master + všechny varianty, u galerie i fotky, které už na kartě jsou (import je nahradí), Obrazky = URL fotek z FTP oddělené **středníkem** (`;`). Čárka nefunguje – robot pak fotky nenačte a galerii karty vyprázdní (UVEX 30. 11. 2026).
   - Když je stejná karta ve dvou souborech, platí ten zpracovaný později (fronta jde od nejstaršího souboru).
2. **KANCL** (úloha Fotky-FTP, **každých 5 min** 5:02–23:57, skript `nahraj-fotky.ps1`) vezme z fronty nejstarší soubor (aspoň 2 min beze změny, aby ho OneDrive stihl dopsat) a nahraje ho na FTP `Obrázky/Eshop/Importy/` jako `import.csv` / `galerie.csv`. Log `D:\Pomocnik\logy\fotky_RRRR-MM.log`: „Importy: NAHRÁNO <soubor> … Ve frontě dalších N“.
3. **Robot BSADMIN** si soubor z webu vezme **do 5 minut** a naimportuje (jen Aktualizovat změněné, nic nezakládá ani nemaže):
   - „Automatický import - 4K import (FTP Importy)“ (robot Id 77, úloha #19) – definice **4K - univerzální**, zdroj `…/Obr%C3%A1zky/Eshop/Importy/import.csv`,
   - „Automatický import - 4K galerie (FTP Importy)“ – definice 4K - galerie (FTP), úloha #20 (obrázky stáhne programovatelný filtr do `4K\…`).
   - „Automaticky import - 4K mastery (FTP Importy)“ (Id 97) – definice 4K - mastery, zdroj `…/Importy/mastery.csv`, mastery pak dokončí `mastery-dokonci.ps1`.
   Všechny **každých 5 min**, fronta 2. Na web pak změnu přenese Synchronizace zásob (do 30 min).
4. Během importu leží soubor v `Importy\Probíhá` (ve složce Importy zůstává jen to, co čeká ve frontě). **Po 9 minutách** (od 28. 11. 2026, dřív 15; `$DrzetMin` v `D:\Pomocnik\nahraj-fotky.ps1`) KANCL nahraje na FTP prázdný soubor (jen hlavička), soubor přesune do `Importy\Hotovo\RRRRMMDD-HHMM-<název>` a hned pošle další soubor z fronty.
- **Celkem:** jeden soubor z fronty zabere asi 10 min (úloha běží po 5 min) – proto víc popisů dávat do JEDNOHO souhrnného CSV, ne do mnoha malých. Od vložení do importu v BSADMIN zhruba 5–10 min, na webu do dalších 30 min. Když je potřeba hned, Tomášův Claude může po importu spustit Synchronizaci zásob ručně (Ovládání robotů → 2. fronta).
- **Kontrola je na Claudovi** (uživatel to tak chce, e-mailové upozornění robotů nepoužíváme): asi 40 min po „NAHRÁNO“ ověřit na webu karty ze souboru (text popisu, názvy, tabulka velikostí, u galerie počet fotek). Když se nic nezměnilo: Roboti → Ovládání robotů → 2. fronta → log robota; soubor změn je na serveru `C:\IPODNIK\BSSHOP\Importy\4K-import-ftp-zmeny.csv` / `4K-galerie-ftp-zmeny.csv`.
- **Kdo může:** kdokoli s přístupem do firemního OneDrive `Pomocnik` (Claude přes propojený počítač – KANCL nebo Mac s připojenou složkou Pomocnik). Na Macu je složka `~/Library/CloudStorage/OneDrive-4KLUCIODKOLs.r.o/Pomocnik`, na KANCL `D:\User\OneDrive - 4 KLUCI OD KOL s.r.o\Pomocnik`.

### Loopback import (vlastní karty → vlastní karty)
- Přidat další… → Loopback. Párovat podle **Pomocný párovací kód <-> id** a v Základním mapování aktivovat **Pomocný párovací kód (import) = sloupec `id`**. Bez toho jsou všechny položky „Nevalidní“.
- Vstupní pole: `skupina_cesta` (Sklad|Eshop|Komponenty|…), `vetev1–7`, `priznak0–9`, `neaktualizovatCeny` aj. Matematický filtr bere pole holým názvem, např. `Obsahuje(skupina_cesta, "|Velké pumpy", …)` (Obsahuje rozlišuje velikost písmen).
- Před ostrým během: Import → Druh ceníku = import → Načíst data → přehled (počty rozdílných) → filtr jen Rozdílné → Označit vše → Aktualizovat. Hlášky „není výrobce“ / „nulová cena“ jsou obecné, nemapovaná pole se nemění.
- „Smazané skladem“ = karty v koši (loopback koš nenačítá); Aktualizovat se jich netýká.
- Import **4K - nadrozměrné (GLS)** (24. 11. 2026) nastavuje jen příznak „Pouze GLS na adresu“ pro Zapletená kola (Silniční, MTB, Gravel, E-bike, Ráfky), Velké pumpy, Trenažery. Zatím se pouští ručně.
- Nové volitelné parametry z Pohody (VPr…) BSADMIN uvidí až po synchronizaci parametrů (Nastavení aplikace, expertní → Synchronizace internetových parametrů a E1 parametrů → Synchronizovat parametry) a restartu.

## Licence a automatické úlohy (z e-mailů BSSHOP 2019–2026)
- Licence **BSSHOP ENTERPRISE + BSADMIN** koupena 06/2021 (faktura 215500878, na dobu neomezenou). Moduly: responzivní šablona, Zásilkovna, GLS parcel, Smartform, platby (ČSOB → GP webpay), Essox, robot Nepoužívané obrázky, Facebook Conversion API, Server Side Tracking (do 2025). Podpora a aktualizace placené ročně, nyní do **14. 5. 2027**. Přídavná licence BSADMIN 4 200 Kč + 1 200 Kč/rok (úkol 164603).
- **Roboty a automatické úlohy si od 25. 11. 2026 upravujeme a zakládáme sami:** BSSHOP zpřístupnil agendy Nastavení robotů a celé Nastavení automatických úloh (na vlastní riziko). Podporu BSSHOP nežádat, oprava trvá aspoň měsíc.
- **Univerzální import „4K - univerzální“** (25. 11. 2026): jedna definice CSV importu pro všechny textové a datové importy. Používá ji robot Id 77 (složka Importy, každých 5 min) a robot Id 72 (zdroj GitHub eshop-4K `web/importy/4K-univerzalni.csv`, jen na vyžádání – Ovládání robotů → Spustit).
- **Automatické úlohy jsou součástí ENTERPRISE.** Dříve je u každého nového importu připravil technik BSSHOP („roboti jsou připravení ve frontě, stačí nastavit interval a zaktivnit“, úkoly 81696 Cyklomax, 81858 LevelSport, 81859 SportImport, 98745 Nassa). Interval a Aktivní pak nastavujeme sami v Roboti → Nastavení automatických úloh. Požadavek do Zákaznického centra formulovat: „připravte robota pro import X ve frontě B (importy)“.
- Roboti běží ve službě BSSHOP na serveru iPodniku (ne v klientu BSADMIN); služba je vypnutá 2:00–4:00 kvůli zálohám. Synchronizace zásob každých 30 min, Eshop objednávky každých 10 min, importy dodavatelů ve frontě B.
- E1 parametr „Neaktualizovat ceny“ (VPrBsNeaktCeny) se edituje jen v Pohodě; skript ho přenáší do BSADMIN každých 30 min a před importy (úkol 99119).
- Koš: do koše posílá jen import Aspire – Produkty u nevalidních (sklad 0 a dodavatel 0 / mimo feed); 4/2024 omylem přesunul všechny karty Aspire (úkol 122121).
- Import Nassa: jednou vyplněný parametr už nemění a seskupení nemění; nové varianty seskupovat ručně (úkol 102124).

## Popisy produktů

Jak má popis vypadat (obsah, šablony, terminologie, oslovení, kontakt) je jen ve skillu **popisy-produktu**. Tady je jen technika webu:
- **Tabulka parametrů BSSHOP** pod popisem je skrytá přes CSS.
- **Záložka Specifikace z feedu** (Whyte, Cannondale) se nemění. Nesmyslné parametry feedu (Kartonové množství, Ročník, Platforma) se u všech produktů Aspire na záložce Specifikace nezobrazují (Tomáš 5. 12. 2026).
- **Feedy a popisy:** Aspire nepřepíše popis, který byl jakkoli upraven.
- Hromadně se popisy dostávají na web jen přes složku Importy (`import-…csv`).

### Obrázky a videa
- **Názvy záložek popisů** (1.–5. popis) se nastavují jen u kořene „Všechny sklady“: Editor kategorií → Všechny sklady → záložka „Další seznamy produktů, titulky popisů produktů a bannery“ → Nadpisy záložek popisů produktů. Teď: 4. = Specifikace, 5. = Návod k použití (4. 12. 2026); záložka se na webu ukáže jen u produktu s vyplněným polem.
- **Návody PDF** výrobce/dovozce dávat do `Fotky\<Značka>` (úloha Fotky-FTP od 4. 12. 2026 nahrává i .pdf, `$Pripony` v nahraj-fotky.ps1) a odkazovat z 5. popisu (sloupec `Popis5`), ne z cizího disku.
- **Obrázky v popisech** jsou na vlastním FTP ve složce `Obrázky/Eshop/<Značka>`, ne odkazem na web výrobce. Nahrávají se samy: soubor uložený do `Pomocnik\Fotky\<Značka>` dá KANCL na FTP do 5 minut (úloha Fotky-FTP, viz skill pohoda). Ručně jen výjimečně přes BSADMIN → Internetový obchod → FTP klient.
- **Další fotky značky** dávat přímo do `Fotky\<Značka>` (ne do podsložky) – úloha Fotky-FTP podsložky na FTP NEnahrává (ověřeno 30. 11. 2026: `Fotky\Uvex\galerie-20261130` zůstal na CDN 404). Soubory se nepřepisují, takže stačí nové jedinečné názvy.
- **Fotky galerie (galerie-…csv) jako JPG** s příponou `-g.jpg` (např. `helma-uvex-quatro-all-black-1-g.jpg`), ne WebP – WebP je jen pro obrázky v popisu. Galerii importovat až po ověření, že soubory jsou na CDN (HTTP 200).
- **Formát:** vždy **WebP**, každý obrázek s vlastním českým **alt** textem a s **width/height** v kódu.
- **Videa** výrobce zkomprimovat a dát na FTP. Produktové video výrobce dát na začátek popisu místo první (hlavní) fotky, aby nebylo schované níž.
- **Fotky v popisu** vždy (ne jen text): dohledat na webu výrobce detailní záběry, fotky na lidech a v akci. Popis nesmí vypadat jako druhá galerie (velká fotka + náhledy). Cíl: hezčí než konkurence a chuť koupit.
- **Výstupy pro web** (CSV k importu, náhledy, ZIPy obrázků) ukládat do podsložek značek v Pomocnik\Fotky (např. Fotky\Sportful).
- **Galerie produktu:** fotky leží na serveru v `C:\IPODNIK\BSSHOP\BSADMIN\Obrazky\<Značka>\<Sezóna>`. První fotka je pohled zepředu. Šedé pozadí z fotek výrobce opravit.
- **Velikosti obrázků na CDN:**
  - `/3/` = 50 px
  - `/0/` = 800 px (výpis, od 1. 12. 2026; dřív 220 px)
  - `/1/` = 500 px (detail)
  - `/2/` ≈ 1 200 px

## Vzhled webu (CSS)

Kde se co mění:
- **Hlavní CSS:** Nastavení → Nastavení aplikace → expertní nastavení → Vlastní HTML → Všechny stránky → Vlastní CSS styly. Nic nemazat. Naše bloky označovat `/* 4K – … */`.
- **Stylesheety:** Internetový obchod → Stylesheety. Osm našich: „4K – detail produktu“ (0, Specifikace), „4K – Nový detail produktu“ (10), „4K - popisy na mobilu“ (20), „4K - Black Friday menu“ (30), „4K – účet zákazníka“ (40), „4K – výpis produktů“ (50), „4K – šířka webu“ (60), „4K – mobilní hlavička“ (70). Vypínají se odškrtnutím Aktivní. V editoru stylesheetu jsou dole tři tlačítka: vlevo „Uložit a zavřít“, uprostřed „Uložit“, vpravo „Zavřít a zahodit změny“ – pozor, ne kliknout vpravo. Po uložení zkontrolovat, že se ve sloupci Délka změnilo číslo.
- **Minifikátor BSSHOP:** vlastní proměnná nesmí začínat číslicí (`--4k-…` rozbije, používat `--k4-…`); znaky mimo Latin-2 (✕, „ “ apod.) v CSS mění na „?“ – ikonky kreslit CSS, v komentářích se jim vyhnout.
- **„4K - popisy na mobilu“** (19. 11. 2026): do šířky 600 px dá v rozbalovacích sadách popisů (.am4k/.wo4k details) samotné fotky (`div > img:only-child`, aspoň 2 vedle sebe) do 2 sloupců, lichou doprostřed. Kód: `web/css/4K-popisy-na-mobilu.css` v repozitáři eshop-4K.
- **Mobil** dělá přes 70 % přístupů. Od 1. 12. 2026 (stylesheet „4K – mobilní hlavička“ + skript `4K-pruh-kategorii-skript.txt` na konci Zápatí → 2. obsah): do 767 px okraje stránky 16 px, v hlavičce tmavá tlačítka 44 × 44 px (ikony hledání a ☰ jsou SVG v CSS) a pod hlavičkou připnutý posuvný pruh hlavních kategorií poskládaný z menu ☰. Pozor: BSSHOP drží pod pevnou hlavičkou mezeru `dc-gi.headerFixPivot` s vlastní výškou a na detailu ji po načtení přepisuje – skript ji každých 700 ms dorovná na výšku hlavičky. Do `dc-con.dcContent` nic nevkládat jako první prvek – mřížka obsahu se skládá podle pořadí a rozhodí se (úvodní stránka).
- **Nedostupné zboží na detailu** (11. 12. 2026, `web/galerie/4K-dostupnost.js`, načítá ho 4K-galerie.js): když není u nás ani u dodavatele, místo „na dotaz“ ukáže „Na prodejně: není“, skryje dopravu, vrácení a vánoční pruh a „Koupit“ nahradí tlačítkem „Hlídat dostupnost“ (Hlídací pes). Zákazníci předtím volali, jestli to nemáme na prodejně. Neměnit zpět bez Tomáše.
- **Zapnutý filtr ve výpisu** (11. 12. 2026, `web/galerie/4K-filtr-aktivni.css`, načítá ho 4K-galerie.js): tlačítko se zapnutou hodnotou černé, řádek zapnutých filtrů ve žlutém rámečku „Zapnutý filtr:“. Při úpravě filtru ve stylesheetu „4K – výpis produktů“ počítat s tím, že tento soubor ho přebíjí.
- **Akční ikony:** Nastavení → Akční ikony.
- **Typy plateb:** Nastavení typů plateb.
- **Dostupnost:** Nastavení dostupnosti.
- **Kategorie v liště:** v Zásobách zaškrtnout Nahrávat na eshop.
- **Skript filtru:** na konec Uživatelského obsahu Zápatí (HTML režim). Ověřit, že ho BSSHOP při uložení nesmazal.
- **Editor Zápatí (1. 12. 2026):** záložka Uživatelský obsah → mřížka Vlastní obsah → rozbalit Zápatí → řádek „2.“ → mřížku posunout doprava (přetáhnout posuvník pod ní) → sloupec „Upravit obsah“ → Responzivní… → záložka Html editor (starý). Změny potvrdit OK (uloží se hned, na webu do minuty). Nové skripty vkládat na konec (Ctrl+End) a soubor zapsat do `web/skripty` + pořadí do `web/README.md`.
- **Schránka Mac → server ve Windows App Beta nefunguje** (1. 12. 2026): Cmd+V i Ctrl+V vloží starý obsah schránky serveru a computer_type u delšího textu jde přes schránku. Postup: kód nejdřív pushnout do repozitáře eshop-4K, na serveru v Edge otevřít `raw.githubusercontent.com/TOMODKOL/eshop-4K/main/…` (adresu psát po kouscích do 15 znaků, to jde jako klávesy), Ctrl+A, Ctrl+C, zavřít Edge a v editoru Ctrl+V. Po vložení zkontrolovat počet řádků. Když se vloží něco jiného: Storno.
- **Black Friday** (vypnuto 9. 12. 2026) = jen jiný vzhled Výprodeje (Flag03): akční ikona „BLACK FRIDAY“, přejmenování filtru v hlavním CSS, barva filtru ve „4K – výpis produktů“, kategorie BLACK FRIDAY v menu (Nahrávat na eshop) a stylesheet „4K - Black Friday menu“. Kód a postup zapnutí/vypnutí: repozitář `web/akce/black-friday/POSTUP.md`. Akční ikona „Výprodej“ zůstává vypnutá (Tomáš 9. 12. 2026). Kategorii BLACK FRIDAY nemazat, je na příští rok.

Postup a testování:
- Před každou změnou záloha. Nový kód dodat jako celý soubor do Stažených.
- Testovat na šířce 1440 px a 390 px.
- Stránky kol se poznají podle `/jizdni-kola-c276/`.

Podpora BSSHOP je potřeba jen na šablonu detailu. Galerii přes celou obrazovku máme od 8. 12. 2026 vlastní (`web/galerie/`, popis ve `web/README.md`): na počítači náhledy ve sloupci vlevo, na mobilu bez náhledů jen čárky pod fotkou a listování prstem jako v galerii telefonu, v titulku bez počtu fotek; šipka vždy uprostřed kruhu. Práce na webu u BSSHOP neobjednávat, když to jde udělat sami (Tomáš 1. 12. 2026: trvá dlouho a stojí peníze) – nejdřív to zkusit sami (CSS, skripty, uživatelský obsah, importy).

### Kde je kód webu

Aktuální kód je v GitHub repozitáři **TOMODKOL/eshop-4K**, složka `web/`. Před úpravou vždy vycházet z něj a novou verzi tam zase uložit.
- **Pravidlo:** `web/css/` a `web/skripty/` jsou přesná kopie toho, co je teď v BSADMIN (srovnáno 26. 11. 2026). Jeden soubor na jeden stylesheet, žádné souběžné verze – staré verze jsou v historii gitu. Každou změnu v BSADMIN hned zapsat do repozitáře a commitnout. Přehled souborů a kam patří je ve `web/README.md`.
- `web/css/4K-novy-detail-produktu.css`: detail produktu (v8.2.1 + dlaždice velikostí 6. 11. + záložky 26. 11.).
- `web/css/4K-vypis-produktu.css`: výpis kategorie (filtr, mřížka, řádkový výpis, stránkování). Počet sloupců se nastavuje číslem `--k4-sloupce`.
- `web/skripty/`: části Zápatí → 2. obsah → Responsivní v pořadí podle `web/README.md`.
- Ověření shody: v editoru stylesheetu Ctrl+A, Ctrl+C, přečíst schránku a porovnat; délka v BSADMIN = počet znaků s konci řádků CRLF.
- `web/popisy/`: vzorový popis kola (SuperSix EVO LAB71).
- `web/emaily/`: master šablona, potvrzení objednávky, vratka a newsletter.
- `web/kategorie/`: texty kategorií.
- `web/ODKAZY.md`: odkazy na návrhy a dokumenty.

U Tomáše na Macu leží pracovní kopie ve Stažených (`~/Downloads`, soubory `4K-…`, `popis-…`, `NAHLED-…`). Nápovědu BSSHOP (BSSHOP-KB-5 až 48.pdf) najdeš ve firemním OneDrive v `Pomocnik\Podklady pro Claude\BSshop - návod` (na KANCL `D:\User\OneDrive - 4 KLUCI OD KOL s.r.o\Pomocnik\Podklady pro Claude\BSshop - návod`, dostupné přes nástroje vzdálené plochy). Kopie je i v Tomášově osobním OneDrive, `Work/4 KLUCI OD KOL/Dokumenty/BSshop - návod`. Než začneš v BSADMIN hledat nastavení naslepo, podívej se nejdřív do návodu.

## Design webu

- **Schválený design webu** se záměrně trochu odchyluje od manuálu 2019. Z hotového webu vznikne nový manuál. Cenovky kol vycházejí z designu webu.
- **Design system „4 KLUCI OD KOL“** (https://claude.ai/artifact/6ruuEdMCdEJPMGs4H4khUQ):
  - písma FK Screamer a FK Screamer Slanted na nadpisy, Good Sans na texty
  - originální loga
  - manuál 2019
- **Žádné abstrakce**, pokud o ně někdo výslovně nepožádá. Logo vždy z originálního souboru.
- **Grafické prvky webu:**
  - šipka → z loga v drobečkové navigaci
  - přeškrtnutá cena šikmo, všude stejně jako na e-shopu – čára vede zleva zdola doprava nahoru (asi −14°), ne vodorovně (Tomáš 9. 12. 2026, nahrazuje dřívější směr)
  - žlutý štítek slevy #ffc524 a zelená „skladem“, jen na webu
  - „4 KLUCI → RADÍ“: slovo za šipkou písmem Slanted, obrysem
- **Responzivita:** web musí fungovat na iPhonu i na desktopu.
- **Detail produktu:**
  - bez štítků vlastností
  - Essox jen jako odkaz „Nákup na splátky“
  - „Doporučit známému“ pryč
- **Šířka webu** (1. 12. 2026): stylesheet „4K – šířka webu“ – od okna 1340 px web nejvýš 1600 px s okrajem min. 40 px (proměnná BSSHOP `--eshop-max-width`, výchozí 1260px), výpis 4 sloupce od 1400 px (`--k4-sloupce`); mobil a tablet beze změny. BSSHOP od 1. 12. 2026 posílá náhledy výpisu v 800 px.
- **Parametrický filtr:** Výrobce vždy hned za Cenou, v každé kategorii.
- **Dostupnost „Na objednávku“** se na webu nezobrazuje (ani u variant ve vyhledávání).
- **Detail v8.3** (větší fotka): nasadit až s velkými obrázky od BSSHOP.
- **Manuál 2019:** když z něj něco přenáším na web, v přehledu napsat co a proč.
- **Úvodní stránka:** návrh schválený týmem 1. 12. 2026 (https://claude.ai/artifact/6HUejKVezNGV96MHx7hF5N). Pořadí: šířka webu (hotovo) → mobilní hlavička (hotovo 1. 12.) → obsah úvodní stránky (fotky a jména dodá Tomáš).
- **Návrhy pro tým:** sdílet tlačítkem Share. Připomínky psát jako komentáře, zapracuje je Claude.

## SEO

- **Nová kategorie = text a SEO.** Každá nová kategorie potřebuje aspoň titulek a meta popis. Hlavní kategorie, značky a řady potřebují i text kategorie. Je to součást zavedení (viz kontrolní seznam), ne dodatečný úkol.
- **Vstupní analýza:** leden 2026, seo-analyza.vercel.app.
- **Požadavek BSSHOP 164701:**
  1. Odkaz ?print=1 se z detailu odstraní.
  2. Disallow pro tiskové stránky se v robots.txt dočasně zruší.
  3. Po vyřazení tiskových adres z indexu Google (kontrola v Search Console) se Disallow vrátí.
  4. Canonical stránkování kategorií dělá BSSHOP.

  Stav se hlídá jednou týdně.
- **Galerie `/2/` jako WebP:** tlačíme na BSSHOP.
- **EANy 2220… (ASSOS) a 2345… (Cannondale lifestyle):** Google je hlásí, ale nechávají se.
- **Texty kategorií:** bez značek Maloja, 7Mesh, Alé, Sportful, Rapha, GT, Sidi a Veloforte.
- **SEO úvodní stránky** (title, meta description, keywords): Internetový obchod → Uživatelský obsah. Popis a Klíčová slova jsou vlevo nahoře v sekci SEO, Titulek a Nadpis (H1) hlavní strany vpravo v sekci Titulek stránky. Ukládá se samo po opuštění pole (ověřeno 23. 11. 2026, návod BSSHOP-KB-5). Popis obsahuje hranici dopravy zdarma – při její změně ho upravit.
- **SEO a text kategorie v BSADMIN:** Editor kategorií → kategorie (filtr nahoře vlevo, Enter) →
  - záložka **SEO**: Titulek a Popis (meta description, do ~158 znaků). Titulek piš **bez „| 4 KLUCI OD KOL“** – web ho za titulek kategorie přidává sám, jinak je tam dvakrát (Lake 2. 12. 2026);
  - záložka **Obsah na stránce**: zaškrtnout „Povolit vlastní obsah“ → Upravit obsah → Zobrazit → Zdrojový kód → vložit HTML (formát kat-obsah) → OK.
  - **A zaškrtnout „Zobrazit na výpise produktů“** (vedle pole Název obsahu). Bez toho se text uloží, ale na webu se nezobrazí – titulek a meta popis přitom projdou (Fizik 30. 11. 2026, návod BSSHOP-KB-14). Kontrola na webu: stránka kategorie musí obsahovat `CategoryUserContent`. „Zobrazit v záložce detailu produktu“ nechat vypnuté (jinak se text kategorie ukáže jako záložka u každého produktu).
  - Ukládá se samo při přepnutí. Hláška „Ověření přepsání novějšího záznamu“ → Ne, pak Aktualizovat a zadat znovu.
  - **Oprava SEO Popisu** (11. 12. 2026, 48 kategorií): klik do Popisu → Ctrl+End → Backspace → psát. Po psaní editor odjede doprava – posuvník dole vrátit doleva a screenshotem ověřit rozložení; teprve pak klikat do filtru kategorií (klik do filtru v posunutém rozložení přepsal Popis kategorie Gripy textem filtru). Když je „Právě editujete:“ prázdné a ve stromu jsou označené dvě kategorie (zaseknutý Ctrl), nic nepsat – stisknout Ctrl a kliknout znovu.
- **Kategorie se zboží i podkategoriemi:** když jsou karty přímo v nadřazené kategorii (např. Středy, Ložiska, Hlavové složení), musí mít v Obsahu na stránce zaškrtnuté „Zobrazit produkty“, jinak web ukáže jen podkategorie a 0 produktů.

## Sortiment a dodavatelé

- **Nové značky:** WHYTE, AMFLOW (modely PR, PX), ISADORE, GOBIK.
- **Klíčové:** Whyte Karve / Karve EVO a Cannondale.
- **Mavic** jen komponenty, **Rapha** jen vzorky.
- **Zapletená kola (Mavic/Zipp):** hluboká struktura kategorií až na model (použití → značka → řada → model), aby zákazník mohl zůstat u řady nebo jít na konkrétní model. Internet u těchto karet zapíná uživatel sám. Na webu jen aktuální modely podle webů výrobců a modely, které má Aspire skladem (ty dostanou Internet).
- **Feedy:**
  - Aspire: B2B API
  - Levelsport: POC RESULT15_POC, LEZYNE RESULT11_LEZYNE; ceny přes mywac.cloud; lyžařské POC ne na web
  - Cyklomax: LAKE
  - Schindler: feed na B2B; kódy karet bez předpony (kód karty = kód Schindleru). Robot feedu Schindler stejně jako BikeBrothers/Progress (5. 12. 2026); jako MOC bere „Akční MOC“ Schindleru, když je nižší, jinak běžnou MOC. SIDI od 5. 12. 2026 dodává Schindler (viz skill pohoda).
    - Značky na web (4. 12. 2026): **Knog a ESIgrips** – popisy, fotky atd. pro všechny jejich karty, ale Internet zůstává zapnutý jen u karet, které ho mají dnes (nové karty nezapínat). „Jen opravit“ (opravit stávající karty, na web nedávat): Sidi, Schwalbe, Continental, Tubolito, Impac, Fulcrum, Look, SKS, Kryptonite, Thule, Dynamic Bike Care, RSP, Bikeribbon, Ciclosport, Cyclus Tools. Ostatní značky Schindleru (Santini, Cratoni, FLR, Hamax, Bosch, Lapierre, Ghost…) neřešit.
  - BikeBrothers (od 4. 12. 2026; feed, kódy s předponou BB – viz skill pohoda): na web zatím jen **Silca, Apidura, Exposure Lights** (jen položky skladem u nás nebo u BB a s cenou), značku po značce, ke každé výběrová stránka kategorií. Ostatní značky BB zatím ne; značky, které v Pohodě ještě nemáme (Thomson, Hirzl, Avona, ARC8…), karty nedostanou – karta vznikne až s první fakturou. Po těchto třech značkách Tomáš počítá s robotem feedu BikeBrothers v BSADMIN.
  - Progress Cycle (plán 25. 11. 2026): feed přes robota BSADMIN, jen Giro, Vittoria a Crankbrothers, denně zakládá jen karty, které ještě nemáme. Kódy s předponou PS; stávající karty Progressu překódovat tak, aby se nerozbily feedy Facebook/Google/Heureka.
  - **Roboti feedů dostupnosti** (4.–5. 12. 2026): BikeBrothers, Progress Cycle a Schindler aktualizují dostupnost u dodavatele a MOC na stávajících kartách každé 2 hodiny v rozšířené pracovní době, nové karty zakládají jen jednou denně. Robot, který bere dostupnost, ji musí vynulovat i u položek, které z feedu vypadly. U Progress Cycle tedy nejen nové karty, ale i dostupnost a MOC stávajících.
  - Peak Design (plán 25. 11. 2026): feed OneFive jen pro data (EAN, kódy, názvy, popisy, ceny), dostupnost z něj nebrat; zakládá jen chybějící karty; párovat podle kódu (ne EAN), kód výrobce bez předpony. Nakupuje se od Agory.
    - Ceny vždy porovnat s feedem OneFive, popisy z peakdesign.com, názvy podle zvyklostí (GNAR velkými). Barevné verze (např. kryty) jsou samostatné produkty bez masteru.
    - Internetový parametr **Model telefonu** (iPhone 18 Pro, iPhone 15, Samsung …) na kartách Peak Design zakládá a plní Claude (přání 27. 11. 2026). Postup zápisu parametru je ve skillu pohoda.
    - Everyday Case „s poutkem“: zatím se neprodávají, na web je nedávat (27. 11. 2026).
- **Bez feedu:** Paul Lange.
  - Cyklospeciality (6. 12. 2026): feed napojit „pořádně, jak jsme zvyklí“ (robot jako u ostatních feedů, přehled pro Tomáše). Na web **Woom** (kola, odrážedla, helmy, oblečení, doplňky; náhradní díly Woom jen opravit), **FÍHA** a **Daysaver** – jen položky skladem u nás nebo u dodavatele a s cenou. Jen opravit: Fidlock, Haven, TowWhee, Liix, Abus, SKS. Ostatní značky (i Micro) neřešit.
  - Rascal (6. 12. 2026): vlastní feed z rascal-bikes.cz; MOC podle feedu robotem BSADMIN (jako BikeBrothers/Schindler); na web chybějící barvy kol a příslušenství – všechny položky, ne jen skladem.
  - Osprey (Aspire, 6. 12. 2026): na web všechny řady, i necyklistické (cestovní tašky, běžecké vesty, vaky, organizéry), každá karta s nenulovou cenou, i když není skladem.
- **Dovozci:** Cyklospeciality (Woom, Rascal, FÍHA), Bottico (DT Swiss).
- **Data pro nové karty** se berou z B2B portálů. Přihlašovací údaje ukládá uživatel přes pomocníka (viz skill pohoda).

## Roboti a synchronizace na web

- Změny z BSADMIN (popisy, názvy) přenáší na web robot **Eshop synchronizátor produktů** v úloze „Synchronizace zásob“ (fronta 2, zhruba každých 30 minut). Ceny a sklady mají vlastní roboty.
- **Kontrola:** Roboti → Ovládání robotů → záložka 2. fronta. Odškrtnout Informace, zaškrtnout kompletní log → Filtrovat. Detail chyby je ve spodním panelu (Ctrl+End na konec). Vpravo je čas do dalšího běhu.
- **OutOfMemoryException** (18. 11. 2026 ve 23:19 a 23:37, po velkých importech popisů): robot spadne a na web nejde nic z popisů ani názvů. V 0:08 prošel sám. Když se opakuje, je to pro podporu BSSHOP (paměť služby). Prevence: velké importy po dávkách a mezi nimi nechat robota doběhnout.
- Chyba „Error reading item … Popis2/techspec“ v detailu není chyba konkrétní karty, ale důsledek nedostatku paměti.

## Spotřebitelská pravidla (ČOI) – dodržovat trvale (od 6. 12. 2026)

Vzniklo z auditu ČOI (Claude Doc „Audit ČOI – 4kluciodkol.cz“, id a64cfd8d-0def-4a1f-bea4-0a207953f47c – tam je stav a otevřené body). Při každé změně webu, šablon e-mailů, obchodních podmínek nebo cen tato pravidla zachovat.

- **Slevy a přeškrtnuté ceny (§ 12a zákona o ochraně spotřebitele):** web ukazuje jako přeškrtnutou cenu **Běžnou** cenu z Pohody (popisek „Běžná cena“ skrývá CSS). Štítky slev nevypínat (Tomáš). Nastavení cen v BSADMIN neměnit (sloupec Běžná cena = běžná; historie Prodejní je zapnutá). Jak se Běžná a Prodejní na kartách nastavují, je ve skillu pohoda, oddíl „Ceny na kartách – Běžná a Prodejní“. Denní kontrolu změn cen dělá Hlídač novinek a cen (níže).
- **Odstoupení od smlouvy – tlačítková novela (§ 1830a OZ, platí od 1. 1. 2027):** musí zůstat všechny vstupy:
  - odkaz „ODSTOUPIT OD SMLOUVY“ v patičce (`web/skripty/zapati-zacatek-odkazy-a-bf-popup.html`),
  - tlačítka „Odstoupit od smlouvy“ a „Vyměnit / reklamovat“ v Můj účet (`web/skripty/4K-ucet-skript.txt` v Zápatí, 2. obsah; `ODST = 30` dní, `VANOCE` = prodloužená vánoční lhůta),
  - bílý box „Odstoupení od smlouvy“ v e-mailu Vyřízeno (expedováno) (`web/emaily/stav-expedovano-zluty-box.html`),
  - klientský portál client.4kluciodkol.cz s potvrzovacím krokem (`objednavka?obj=…&email=…&akce=odstoupit`).
  Po každé úpravě patičky, Můj účtu, šablon e-mailů nebo portálu ověřit, že tam jsou a fungují. BSSHOP přepisuje `href="'` na `href="//www…'` – v uloženém kódu skládat `'hr' + 'ef="'`.
- **Obchodní podmínky v5 (platné od 6. 12. 2026, Tomáš schválil celé znění):** jedno souvislé znění po celkové kontrole – čl. 1 objednávka a uzavření smlouvy (spotřebitel vs. nákup na firmu, tlačítko „Objednávka zavazující k platbě“, kodex chování, přístup ke smlouvě), 2 ceny, 3 dodání (max. 30 dnů, kola, nadrozměrné jen GLS), 4 převzetí, 5 doprava a platba (ESSOX, dárkové poukazy), 6 výměna = dobrovolná služba, 7 odstoupení (7.2 tlačítko podle NV 66/2026 Sb., 7.3 náklady na vrácení: Zásilkovna 79 Kč, kolo ~800 Kč, elektrokolo ~1 200 Kč; 7.9 Vánoce), 8 reklamační řád, 9 nedostupné zboží, 10 GDPR, 11 spory a dozor (ECC pro SK), 12 závěrečná ustanovení. Záhlaví: sídlo a prodejna, IČO, DIČ, OR KS Brno C 114279, telefon, e-maily. Čísla článků a kotvy #cl-1…#cl-12 a #vanoce se nesmí měnit (odkazují na ně e-maily, portál a web).
  - **OP neměnit po kouskách** (Tomáš 6. 12. 2026: „aby jsme to pořád dokola neměnili“). Jediný zdroj je `web/stranky/op-v5/op-v5-zdroj.txt`; po úpravě spustit `python3 web/stranky/op-v5/op_v5.py` (vygeneruje HTML pro web a markdown pro dokument auditu) a nasadit web i PDF najednou. Před každou změnou projít celé znění, ať nevznikají duplicity a rozpory; ceny dopravy a pravidla vracení musí sedět s košíkem a s praxí (`eshop-doprava`).
  - Na webu: Uživatelské stránky → Obchodní podmínky → Responzivní → záložka „Html editor (starý)“ → dole „HTML“. Obsah nahradit: kliknout do kódu, Ctrl+A, **bez dalšího kliknutí** Ctrl+V (po kliknutí se výběr zruší a vložení se přidá k původnímu textu – stalo se 6. 12.), pak znovu Ctrl+A, Ctrl+C a porovnat s pomocníkem (bez mezer musí být shodné), teprve potom OK. Při chybě Storno a znovu. PDF nahrává `D:\Pomocnik\op\op-ftp-v5.ps1 -Nahrat` (název zálohy u další verze změnit, ať se nepřepíše starší).
  - **Každá změna OP = čtyři kroky:** (1) text na webu, (2) PDF přes `web/stranky/op-pdf` (WeasyPrint, firemní fonty) nahrát na FTP `/media/order/ObchodniPodminky_0_cz.pdf` (příloha e-mailu „Přijali jsme objednávku“; předtím zálohovat původní PDF), (3) nové datum „platné od“, (4) obsah schvaluje Tomáš.
- **Termíny:** po 15. 1. 2027 odstranit z OP čl. 7.9 (vánoční lhůta) a přegenerovat PDF; před dalšími Vánoci nastavit nové datumy ve `VANOCE` (skript Můj účet) a v čl. 7.9. Cookie lišta: viz níže.
- **Přístupnost (zákon 424/2023 Sb.):** 4 KLUCI OD KOL je mikropodnik (méně než 10 zaměstnanců a obrat nebo bilanční suma do 2 mil. EUR), proto výjimka. Kdyby firma tyto hranice překročila, řešit přístupnost webu.
- **Tlačítko objednávky (§ 1826a odst. 2 OZ):** v posledním kroku košíku musí stát „Objednávka zavazující k platbě“ (BSSHOP píše „Koupit“, to nestačí). Dělá to `web/skripty/4K-tlacitko-objednavky.html` v **Uživatelský obsah → Objednávka → Krok 3.** (Zobrazit responsivní zapnuto). Zápatí se v košíku (objednat-krok1–3) nevykresluje – skripty pro košík patří do skupiny Objednávka. Ověřit lze jen průchodem košíkem do kroku 3 bez odeslání (vyplnit kontaktní údaje, nikdy neklikat na tlačítko).
- **Cookie lišta (ÚOOÚ):** text v Uživatelský obsah → Ostatní → Souhlas s užíváním cookies (nesmí říkat, že používáním webu souhlasíte); tlačítko „Odmítnout vše“ stejně výrazné jako „Povolit vše“ dělá `web/skripty/4K-cookies-odmitnout.html` v Zápatí 2. obsah a v Objednávka → Krok 3. Odmítnutí = uložit výběr bez kategorií (cookie `cookies_confirmed=FC;AD,AN,4,5`, Google consent denied). Odkaz „Cookies“ v patičce otevírá nastavení znovu.
- **Kontakt:** stránka /kontakt/ (Uživatelské stránky → KONTAKT) má úplné údaje (firma, adresa, IČO, DIČ, telefon, e-maily, otevírací doba) – klik v menu vede na /#kontakt, ale přímá adresa musí fungovat taky.
- **GPSR:** blok „Výrobce / odpovědná osoba v EU“ na kartách (skript v Zápatí, mapa výrobců podle značky, 73 značek k 6. 12. 2026) a H-věty u chemie podle kódu výrobku. **Nová značka na webu = doplnit ji do mapy výrobců** (výrobce s adresou a e-mailem/webem, u výrobce mimo EU i odpovědnou osobu – obvykle dovozce). U Wahoo (nakupujeme přímo) je odpovědnou osobou/dovozcem 4 KLUCI OD KOL; Chromag = Protocycles, Sahmurai = FC Bike Import; značka GT už neexistuje (6. 12. 2026).
- **Otevřené body auditu** (stav v dokumentu auditu): nejnižší cena za 30 dní u slev (Tomáš štítky nevypíná), kontrola OP advokátem (Tomáš).

## Hlídač novinek a cen (od 6. 12. 2026)

- **Kde:** od 9. 12. 2026 modul **Hlídač novinek** v 4K Admin – https://client.4kluciodkol.cz/admin/hlidac (přihlášení do Clientu, přístup se přiděluje v části Kolegové). Dvě záložky: **Novinky ve feedech** (#novinky) a **Změny cen** (#ceny). Dřívější stránka v Claudovi (artefakt 3EJzHpcEhudE9ZTGtAb5Gx) se už neaktualizuje a nepoužívá.
- **Jak vzniká:** KANCL úloha \Pomocnik\Hlidac denně 6:12 (`D:\Pomocnik\hlidac\hlidac.ps1`, asi 15 min) porovná feedy dodavatelů (Aspire, BikeBrothers, Progress, Schindler, Levelsport POC + LEZYNE, Cyklomax, Rascal, Cyklospeciality – staženy úlohou Feedy v 5:47) se snímkem z předchozího dne (`hlidac\snimky\feed_*.csv`) a přes mServer načte karty, které jsou na webu nebo skladem (`SKz.IObchod = 1 OR SKz.StavZ > 0`, asi 21 tisíc), a porovná Prodejní s předchozím snímkem (`snimky\karty.csv`). Výstup `hlidac\data.json` + `souhrn.txt`, log `hlidac\hlidac.log`. Na konci skript sám pošle data.json do 4K Admin (`hlidac\hlidac-client.ps1` → `POST /api/sync/hlidac`, v logu řádek „4K Admin: novinek N, zmen cen C“). Naplánovaná úloha Clauda „Hlídač novinek a cen – ranní kontrola a úkol“ (denně 6:43) zkontroluje, že data došla, a když je něco nového, založí úkol v Todoistu (projekt Otík, termín dnes, odkaz do 4K Admin).
- **Novinka jen když je co rozhodnout** (9. 12. 2026): výrobek z feedu, ke kterému už máme kartu na webu (podle EAN, pak kódu; Internet zapnutý), hlídač jako novinku nezakládá (`hlidac.ps1`, `continue` při tvorbě `$nove`). Karty bez Internetu zůstávají („máme kartu (ID …)“).
- **Volby kolegů** (Na web / Jen opravit / Nechat), **Přeceněno** a **stav zpracování** jsou v databázi Clientu (tabulky `hlidac_volby`, `hlidac_preceneno`, `hlidac_zpracovani`; id výrobku = `Zdroj|kód` s nepísmennými znaky nahrazenými `_`, id přecenění = `datum_idKarty`). U každé volby je vidět, kdo ji dal. Stav zpracování (`rozpracovano` / `hotovo` / `problem`, `kdo`, `pozn`, `karta`) ukazuje Hlídač přímo u výrobku (filtr *K rozhodnutí / Vybrané, nehotové / Hotové / Vše*) – přehled patří do Hlídače, **ne do Todoistu**.
- **API pro Otíka** (z KANCL přes PowerShell, klíč `(Nacti-Udaj 'client_klice').GetNetworkCredential().Password` po `. D:\Pomocnik\spolecne.ps1`, hlavička `Authorization: Bearer …`): `GET /api/hlidac/vyber` = volby Na web / Jen opravit, které ještě nejsou hotové, i s údaji z feedu; `POST /api/hlidac/zpracovani` s `{"items":[{"id","stav","kdo","pozn","karta"}]}` = zápis stavu. Ondrův Claude API nevolá (nemá KANCL) – výběr zpracovává Tomášův Otík.
- **Tlačítko „Zpracovat výběr (N)“** v Hlídači (rozhodnutí Tomáše 12. 12. 2026): zpracování **spouští přímo tlačítko** – může ho stisknout kdokoli včetně Ondry, s polem na poznámku se zvláštními pokyny pro Otíka. Žádné kopírování příkazu do Clauda a Otík **nikdy nechce přihlášení do Clientu**. Varianta „Obojí“: Otík na KANCL začne hned a naplánovaná úloha **„Hlídač novinek – zpracování výběru“** dokončí, co potřebuje obrazovku; v chatu to jde spustit i dál („zpracuj výběr z hlídače“). Hlídač ukazuje podrobný průběh krok za krokem; co Otík bez obrazovky neudělá (např. zaškrtnout „Neaktualizovat ceny“ v BSADMIN), nabídne jako pokyn ke zkopírování do chatu. (Dřív tlačítko jen kopírovalo příkaz.)
- **„Zpracuj výběr z hlídače“** (Tomášův Otík přes KANCL): (1) `GET /api/hlidac/vyber`; zpracovat `web` a `opravit` bez stavu hotovo a bez čerstvého (< 2 h) rozpracovano. (2) Hned zapsat přes `POST /api/hlidac/zpracovani` stav rozpracovano + kdo „Otík“. (3) Zjistit stav: Pohoda mServer podle kódu (`SKz.IDS IN (…) OR LEFT(SKz.IDS,8) IN (…)`) i EAN; dodavatel – u Aspire `Ceníky\Aspire\Aspire_katalog.xml` (sklad = součet `Mnozstvi`, MOC = `DoporucenaMoc` **už s DPH**). (4) `web`: jen když je skladem u nás nebo u dodavatele a má cenu a fotku – pak jako u Přípravy značky (kategorie podle historických karet, název, Internet, fotky z robota Aspire, ověřit na webu); jinak nic neměnit a zapsat `problem` s důvodem. (5) `opravit`: chybějící kartu založit z feedu do !Importy/<dodavatel> (Internet vypnutý, Prodejní = Běžná = MOC dodavatele) a opravit název podle pravidel; u existující karty jen název a prodejní cena proti MOC dodavatele, nic nepřesouvat, Internet neměnit; karta skladem s vypnutým Internetem = doporučení do poznámky. (6) Ke každé volbě `hotovo`/`problem` + poznámka. `nechat` = nic.
- **Pravidla zpracování (9. 12. 2026, Tomáš):**
  - **Lezyne z Aspire nikdy na web** (podklady hlídače, bod 8). Oficiální dovozce Lezyne je Level Sport; Aspire Lezyne má, ale nesmí ho na českém trhu aktivně nabízet, proto u něj nemá MOC (0). Karty Lezyne z feedu Aspire nechat s vypnutým Internetem a s nulovou cenou na web nikdy. U volby „Na web“ zapsat `problem` s odkazem na kartu stejného výrobku od Level Sportu (podle EAN); u „Jen opravit“ jen opravit název. Objednat od Aspire se dá, když je potřeba.
  - **Položky Aspire bez EAN** (13. 12. 2026): robot je od přepnutí párování na kód zakládá sám (do 12. 12. ne – volby „Na web“ u nich končily jako `problem`, karta neexistovala). Karta vznikne při běhu robota produktů (denně 8:00) v `!Importy/Import Aspire`, takže ranní novinka může mít kartu až po 8:00.
  - **Aspire NON_STANDARD** (12. 12. 2026, Tomáš): vadná nebo vystavená kola – stejná kola jako ve feedu. Popis nový nedělat, převzít stávající popis kola a nahoru do žlutého boxu dát viditelné upozornění (vadné/vystavené kolo); uvést to i v názvu karty. Cena = nákupní + 20 % a zaškrtnout „Neaktualizovat ceny“, aby cenu nepřepsal feed Aspire.
  - **Duše** (jakékoli značky) zatím jen připravit **bez Internetu**: kategorie podle historických karet, název, fotky – Internet nezapínat, na webu neověřovat; zapsat `hotovo` s poznámkou „Připraveno bez Internetu (duše zatím nezveřejňujeme)…“.
  - **Hotovo jen s ověřenou fotkou** (9. 12. 2026 – úloha zapsala Hotovo 9 kartám, které byly na webu bez fotek, Tomáš: „není nic hotové“): u „Na web“ po zapnutí Internetu vždy spustit robota Aspire – stažení obrázků (2. fronta) a Synchronizaci zásob a na stránce -p<ID> ověřit produktovou fotku (ne jen bannery/popupy). Když robota spustit nejde (BSADMIN nespuštěný / chce heslo – heslo nikdy nezadávat) nebo fotka ještě není, zapsat `rozpracovano` s poznámkou „Na webu, ale BEZ FOTKY – čeká na robota…“, nikdy `hotovo`.
  - **Hotovo jen s popisem** (9. 12. 2026, Tomáš: „vždyť tam nejsou udělané popisy?!“ – 10 karet šlo na web jen s textem z feedu): u „Na web“ (i u duší) vždy udělat popis podle skillu **popisy-produktu**. Nejdřív hledat na webu sesterskou kartu stejného modelu v jiné barvě/rozměru s hotovým `am4k`/`wo4k` (mServer `SKz.Nazev LIKE '%model%' AND SKz.IObchod = 1`) → převzít popis, změnit větu „Tato varianta je v barvě …“, barevné fotky a alt; jinak nový popis podle šablony typu produktu (údaje z katalogu dodavatele a webu výrobce, fotky z katalogu dodavatele/výrobce do `Fotky\<Značka>\<podsložka>`). Sloupce `Kod;KratkyPopis;Popis` (+ `Velikosti` u zboží s velikostmi), řádek pro master i všechny varianty, CSV do `Fotky\Importy`. Stav `hotovo` až po ověření na webu (`.am4k`/`.wo4k` v popisu, obrázky v popisu se načítají); do té doby `rozpracovano` s poznámkou „čeká na import popisu“.
  - Do stavu zpracování zapisovat i pole **`karta`** = ID karty v Pohodě (číslo; u masteru ID masteru; když karta neexistuje, pole vynechat).
- Zkušenost 8. 12. 2026: prvních 16 voleb (Aspire: Osprey, Michelin, Maxxis, SRAM, Fizik, Cannondale) mělo u Aspire 0 ks a většina karet ležela v Koš - Skla/Archiv. Hlídač do 8. 12. násobil MOC Aspire 1,21 navíc (opraveno v hlidac.ps1, novinky.csv i data.json).
- Do hlídače patří i nové feedy Rascal a Cyklospeciality; hlídač se řeší ve vlastním projektu claude.ai „Hlídač novinek z feedů“ a o novinkách ví i Ondra (6. 12. 2026).
- Změny Prodejní dělají roboti BSADMIN průběžně (BikeBrothers, Progress, Schindler zhruba po 2 h); hlídač je ukáže další ráno. Štítek „nižší“ = Běžná je pod novou Prodejní (po zdražení), Běžnou je potřeba srovnat přeceněním v Pohodě.

## Úklid a automatizace

- **Úklid karet z feedů do koše** (náhrada úlohy BSSHOP 93110; 4.–5. 12. 2026): pro všechny feedy dodavatelů, ne jen Aspire. Dělá to Claude sám v BSADMIN (neobjednávat u BSSHOP) a má běžet jako automatický robot, ne ruční měsíční klikání.
  - Do koše jen karta, která není ve feedu dodavatele, není u nás skladem a neměla pohyb letos ani loni (ochrana běžného A předchozího roku). Nepřesouvat hned v lednu – překryv roku v účetnictví a vratky zákazníků. Nic, co by ovlivnilo účetnictví, Statistiky 4K nebo Výsledovku 4K.
  - Karty přesunuté do koše dostanou příznak Archiv (Internet zůstává zapnutý).
  - Vynechat Viva, Castelli, Assos a Nitro – nejsou zboží z feedu.
  - Import Aspire smí jen navíc zapisovat datum importu (E1 parametr „Datum importu“), nic jiného v něm neměnit.
  - Každý krok před provedením Tomášovi vysvětlit (vedlejší účinky).
  - Feedy dodavatelů (5. 12. 2026): Aspire, Level Sport, Cyklomax, Progress Cycle, Peak Design, BikeBrothers, Schindler. Feedy Nassa a Level Sport Veloforte jdou smazat. Nové feedy přidat do denního stahování pomocníka.
- **Úkol „Automatizace“:** pravidelná kontrola, výstupem je přehled ke schválení. Hlídá:
  - texty kategorií proti skladu
  - prázdné kategorie
  - rozbité výpisy
  - zakázané značky
  - karty bez fotky nebo popisu a zdvojené karty
- **Budoucnost:** popisy hromadně z odkazu nebo kódu produktu u výrobce.
- **Odložené karty** (Galfer, Hiplok, Maxxis, Apidura, Sea to Summit, Zipp): připomenout, až se bude dělat daná značka.

## Vyhledávání

- **Vlastní vyhledávání:** objednávka Elasticsearch u BSSHOP je zrušená (24. 11. 2026). BSSHOP přesto 1. 12. 2026 zapnul test Elasticsearch (testovací režim jen v prohlížeči, který otevře jejich aktivační odkaz; cena 1 500 Kč/měsíc) – Tomáš zvažuje, jestli se vyplatí proti vlastnímu vyhledávání. Vyhledávání (našeptávač + stránka výsledků) dělá Claude vlastním skriptem. Placené AI vyhledávání (Luigi's Box apod.) nechceme.
- **Kódy a označení přesně** (8. 12. 2026, Tomáš: „vyfiltrovat přesně podle toho co napíšu“): slovo s číslicí (61801, 12x21x5) se hledá jen přesně nebo jako začátek kódu; podobné kódy (61803, 6801) jen jako záchrana při překlepu, když přesná shoda není vůbec. Text v uvozovkách ("61801 LLB") musí být v názvu nebo kódu přesně v tomto pořadí. Neoslabovat zpět na podobnostní hledání čísel.
- **Seskupování variant ve výsledcích jen podle barvy** v celém sortimentu. Jiný model, velikost nebo verze (iPhone Pro × Pro Max, Cytal × Cytal Lite, SuperSix EVO 1 × EVO 1 SL) je samostatný produkt.
- **Ladění:** na skutečných dotazech ze Statistik vyhledávání.
- **Synonyma:** navrhnout, nasadit až po OK.

## E-maily

- **Styl:** jednotný (logo_mail_v2.png, zelené ukazatele průběhu).
- **Hotové e-maily:** potvrzení, zpracování, odběr, expedice, storno, odstoupení, vratka.
- **Čeká na BSSHOP:** interní potvrzení.
- **Komu:** pokročilé stavy jen pro objednávky 8810…
- **Editor BSSHOP:**
  - `and` místo `&&`
  - po uložení zavřít a zkontrolovat konec kódu
  - testovat jen v Testovacím režimu, nikdy na skutečných objednávkách
- **Storno** přes Vyřízeno.
- **Zpracování:** jen při vyplněné Poznámce pro zákazníka.
- **Kopie na eshop@** stejná jako zákazníkovi. Pohoda posílá z info@.
- **PDF faktury zákazníkům** (30. 11. 2026, mění dřívější „neposílat“): jednou denně ve 20:00, jen objednávky e-shopu odeslané dopravcem (ne osobní odběr), odesílatel eshop@4kluciodkol.cz, bez skryté kopie Tomášovi. Kontrolovat, že faktury opravdu odešly. Faktura = skutečné PDF z Pohody (stejné jako tištěné), i ke stažení v účtu zákazníka.
- **Číslo zásilky** patří do Poznámky vydané faktury, a to co nejdřív. Jinak robot pošle „Odesláno“ bez čísla.
- **Plán:** Zásilkovna/GLS přes API.
- **Doprava podle příznaků karty** (BSADMIN, Příznaky produktu): kola mají „Jízdní kola (A)“ (jen PPL, platí i pro rámy). Nadrozměrné zboží – zapletená kola, ráfky (Zapletená kola → Ráfky), velké pumpy, trenažéry – má „Pouze GLS na adresu (D)“: nejde přes Zásilkovnu a vratky jen vlastní dopravou zákazníka. Příznak se zatím nastavuje ručně u celých kategorií, u nových karet těchto kategorií ho zkontrolovat (24. 11. 2026).
- **Návody k dokladům** (od 6. 12. 2026): zákazník má dostat klikací odkazy na návody a prohlášení o shodě ke všemu, co koupil – v textu e-mailu s dokladem z Pohody (HTML šablona z info@) i ve faktuře, kterou BSADMIN posílá ve 20:00 (šablona je stejná). Odkazy vždy aktivní. Dokumenty Aspire z B2B pro celou nabídku z feedu, která je opravená nebo na webu (kola, pláště, Motorex, Peaty's…), kopie na disku D a v OneDrive, FTP jen podle potřeby. Kde odkazy na kartě leží: skill pohoda, Pole nové karty. Prohlášení o shodě výrobce jen anglicky (Tomáš 10. 12. 2026): přeložit do češtiny a sloučit s anglickým originálem do JEDNOHO PDF (česky první), aby zákazník dostal jediný odkaz.
- **Dárkové poukazy:** zatím tištěné, uplatňují se číslem v poznámce.

## Malé cenovky zboží
- Tisk z Pohody na Brother QL-700 (ne DYMO), štítky 54 × 17 mm, lepí se na původní visačky – co nejmenší. Chce se na ně přidat složení česky; u oblečení (dlouhé názvy s barvou) stejná délka, větší výška (6. 12. 2026, doladí se). Tisk jen na vyžádání (viz skill pohoda).

## Cenovky kol

- **Formát:** A6, čtvrtina A4, kraftový papír, tenké ořezové linky. Tisk jako PDF A4.
- **Design:** „Parametry“, vychází z webu, přeškrtnutí šikmo.
- **Dlaždice podle kategorie:**
  - Silniční a Gravel: Rám, Sada, Převody, Ráfky
  - Horská celoodpružená: Rám se zdvihem, Vidlice se zdvihem, Přehazovačka, Ráfky
  - Horská s pevným rámem: Rám, Vidlice se zdvihem, Přehazovačka, Ráfky
  - Elektro celoodpružená: Rám se zdvihem, Vidlice se zdvihem, Motor, Baterie
  - Elektro s pevným rámem: Rám, Vidlice se zdvihem, Motor, Baterie
  - Elektro gravel: Rám, Motor, Baterie, Sada
  - Dětská: Velikost, Věk, Výška, Počet převodů