# Příprava značky z feedu Aspire – postup, dorozumívání a deník poučení

Tento soubor je živý. Po každé značce (nebo když Tomáš opraví chybu) doplnit **Deník poučení** dole a, když jde o obecné pravidlo, upravit i postup. Cíl: s každou značkou méně chyb a méně dotazů.

## Jak se s Tomášem dorozumíváme (aby bylo co nejméně chyb)

1. **On vybírá klikáním, ne psaním.** Kategorie vybírá na stránce „Výběr kategorií z feedu“, doplňující otázky dostává jako klikací volby (AskUserQuestion, max. 4 otázky, každá 2–4 možnosti s krátkým popisem, co volba udělá). Nikdy po něm nechtít vypisovat seznamy kódů nebo kategorií.
2. **Ptát se jen na to, co z dat nevyplývá a mění výsledek** (pravidlo zapnutí, staré modely, sporné zařazení). Co lze zjistit v Pohodě, na webu nebo u výrobce, zjistit sám.
3. **Než něco řeknu, ověřím to v datech.** Žádné „asi“ o tom, kde karty leží nebo jak web funguje – podívat se (mServer, BSADMIN, web, kód webu v repozitáři eshop-4K). Když nevím, říct „nevím, zjistím“ – ne hádat (29. 11.: špatně jsem tvrdil, že barevné „Varianty“ dělá master; dělá je náš skript vyhledávání).
4. **Nejdřív se podívat, jak to u nás už je** (stejný typ zboží u jiné značky: kategorie, názvy, mastery, duplicity) a udělat to stejně. Nevymýšlet nové uspořádání.
5. **Screenshoty od Tomáše = konkrétní chyba na webu.** Vždy dohledat příčinu u všech podobných karet, ne jen u té jedné (řidítka Aero → všechna řidítka; jedna helma i-vo 2 → celá řada i i-volute).
6. **Výsledek ověřit na webu**, ne v BSADMIN (synchronizace ~30 min). Hlídat skriptem na pozadí (curl stránek: 404 / H1 / class="am4k" / og:image / tlačítka velikostí) a hlásit až ověřený stav.
7. **Hlášení stručně a česky:** co je hotovo (ověřeno), co čeká a proč, co jsem vynechal a proč, max. jedna otázka na konci. Zprávy z robotů a čekání také česky.
8. **Když něco selže, říct to hned a přesně** (která odpověď mServeru, kolik karet), opravit a znovu ověřit. Odpověď mServeru vždy otevřít – prázdný soubor = nic se nezapsalo (29. 11. 9817 při plném disku).

## Postup krok za krokem

1. **Načíst stav z Pohody (mServer, jen čtení, bez ptaní):**
   - `listStock` podle storage `SKLAD/!Importy/Import Aspire/<ZNAČKA>` (prefix bere i ZNAČKA Focus / ZIMNÍ – počítat po složkách)
   - a `queryFilter` `SKz.Nazev LIKE '%značka%'` (najde i karty s vypnutým Internetem přímo v kategoriích e-shopu – tam leží „chybějící“ karty, ne v importu; řidítka Cannondale 29. 11.).
   - Odpověď může mít stovky MB (Fizik 178 MB) – parsovat iterparse. Z odpovědi si vzít i ID členění (`stk:storage/typ:id`).
2. **Oddělit duplicity:** karta z importu se stejným kódem nebo EAN jako karta v SKLAD/Eshop = duplicita (na stránku nedávat). TEST karty vynechat.
3. **Stránka „Výběr kategorií z feedu“** (https://claude.ai/artifact/RUNGd6k18ATivxWR3AGr8t, soubor `scratchpad/vyber/vyber-kategorii.html`, data v `const DATA = {...}`):
   - publikovat VŽDY na tuto adresu (parametr `url`), ne jako novou – nová kopie nemá databázi a Odeslat nefunguje (29. 11. Fizik).
   - U velkých skupin (tretry) rozdělit po řadách modelů a do názvu dát počet barev.
   - Do `naweb` dát, co už na webu je.
4. **Po „hotovo“ přečíst volby** (ArtifactData `vybery/<značka>`). Když dokument chybí, nepsat „hotovo“ – zeptat se, jestli vybíral v původní stránce; když pošle screenshoty, vzít volby z nich.
5. **Doplňující otázky klikáním:**
   - pravidlo zapnutí (jen skladem / s cenou / vše),
   - jen aktuální modely? (ověřit na webu výrobce – Fizik: Shopify `/en-eu/products.json?limit=250&page=N`, Peaty's `/products/<handle>.json`, Uvex stránky produktů),
   - sporné typy (městské helmy).
6. **Plán karet (skript):** cílová kategorie podle existujících kategorií webu (typ → značka → model), jednotný název `typ Značka model barva velikost` (FIZIK → Fizik, bez kódů výrobce v závorce), u variant název masteru + velikost.
   - Vyřadit: staré modely, které výrobce už nemá, POS/merch podle volby, zdvojené karty.
7. **Chybějící podkategorie založit** přes mServer `str:storage` a **hned v BSADMIN zapnout Nahrávat na eshop – teprve potom do nich přesouvat karty** (karty v kategorii bez Nahrávat na eshop zmizí po synchronizaci z webu, 404). Postup (cesta po `code`, i `MTB/Gravel` funguje). Odpověď vrátí ID → v updatu karet použít `stk:storage/typ:id` (spolehlivější než cesta s lomítky). **Číslo kategorie na webu = ID členění** (`-c1944` = 1944).
8. **Zapnutí:** jeden mServer update (`stk:name` max 90 znaků, `stk:isInternet true`, `stk:storage/typ:id`) + CSV názvů do Importy (`Kod;KratkyNazev;DlouhyNazev`).
   - Ověřit odpověď (počet `state="ok"`, poznámky).
9. **BSADMIN:**
   - Nahrávat na eshop u nových kategorií (strom → filtr názvu → klik na uzel → zkontrolovat nadpis „Kategorie:“ → zaškrtnout dole vlevo; při aktivním SQL filtru je panel šedý → Zrušit filtr).
   - Robot Aspire – stažení obrázků je ve **2. frontě** (Ovládání robotů → záložka 2. fronta → Automatická úloha → „Automatický import Aspire - stažení obrázků“ → Spustit).
10. **Mastery (velikosti):** Aspire posílá master („text“) + varianty u helem, treter, oblečení. Karty bez masteru (Peaty's, sedla po šířkách) přes mastery NEseskupovat – délky/velikosti (ventilky 42/60/80 mm) řeší funkce „Varianty“ (Tomáš 1. 12. 2026: „to se neřeší přes mastery přece“); barvy zůstávají samostatné produkty.
    - **Každá varianta musí mít správný a jedinečný parametr Velikost**, jinak web ukáže seznam celých názvů.
11. **Popisy:** nejdřív zkontrolovat web – karty z feedu často už popis mají (Fizik 29. 11.: všech 106). U nových barev stejného modelu převzít popis z webu a změnit větu „Tato varianta je v barvě …“.
    - Starší karty značky, které na webu byly už dřív, mají často staré popisy – projít i ty (Peaty's).
12. **Ověřit na webu** skriptem (všechny stránky: 404 = ještě nesynchronizováno; H1 = nový název; am4k = náš popis; og:image = fotka; u variant tlačítka velikostí).
13. **Barevné skupiny („Varianty (N)“ s dlaždicemi):** dělá je náš skript vyhledávání (repozitář TOMODKOL/eshop-4K, `web/hledani/build_index.py`), index se přepočítá každou noc kolem 4:00 (crawl webu). Spojuje barvy téhož modelu podle názvu/kódu.
    - Vynechané kategorie jsou v `SKUPINY_NE`: od 29. 11. jen Výživa a Dárkové poukazy (Komponenty a Příslušenství se seskupují).
    - Ráno po zavedení značky zkontrolovat, že se skupiny vytvořily.
14. **Hlášení Tomášovi + zapsat poučení** do deníku níže.

## BSADMIN – osvědčené kroky (výběr více řádků, seskupení, koš)

- **Výběr řádků:** klik na první řádek + `shift+Down` (Ctrl/Shift+klik přes vzdálenou plochu nefunguje). V mřížce Zásob nikdy Esc ani Ctrl+A.
- **SQL filtr** platí jen v aktuálně vybrané kategorii stromu. Ve stromu vybrat kategorii, kde karty leží, nebo zrušit „Jen položky z hlavní kategorie“.
- **Seskupit:** pravé tlačítko na řádku → Seskupení → Seskupit položky. Při přidání karet k existujícímu masteru označit i master.
- **Uložit** tlačítkem v levé liště detailu (první ikona „Uložit všechny změny“), ne v kontextovém menu – v menu je hned pod ním „Vytvořit novou položku“ (29. 11. omylem vznikla prázdná karta „Nová“, poslána do koše).
- **Hláška „Některé produkty byly změněny jiným uživatelem“** = mezitím zapisoval mServer. Ano = přepíše; potom znovu poslat XML parametrů.
- **Oddělit položky** (od masteru) je ve stejném podmenu.
- **Koš:** pravé tlačítko → Přesunout do koše → Ano. Trvale odstranit nikdy bez potvrzení.

## mServer – osvědčené kroky

- **Parametr Velikost (ID 5)** na kartě, která ho už má, změnit jen `stk:intParameter` s `stk:actionType/typ:update/ftr:filter/ftr:id`=5 + `stk:intParameterID` 5 + hodnota. Bez actionType vrátí jen varování „lze přiřadit pouze jednou“ a nic nezmění. Na kartě bez parametru stačí přidat (bez actionType, s `stk:intParameterType textValue`).
- **`lst:listStorageRequest` členění nevypíše** (vrací sklady). Strom členění zjišťovat z `stk:storage` načtených karet nebo z webu.
- **Členění, které neexistuje** → chyba 108 „Neznámé členění“, karta se nezmění (bezpečné na zkoušku).
- **Čísla dataPack** se sdílí s jinými úlohami (GP výpisy) – před odesláním zkontrolovat odpovedi/odeslano, ať se číslo neopakuje.
- **Velké výpisy** (`listStock`) parsovat iterparse; odpověď do 200 MB se stáhne přes device_stage_files.

## Deník poučení (přidávat dole, nejnovější poslední)

- 29. 11. Cannondale: brašny podsedlové = kapsičky; rámy jsou u kol v kategorii modelu; láhve = Bidony.
- 29. 11. Uvex: městské/univerzální helmy (i-vo 2, i-volute, Stride, City) na web nejdou; typ helmy brát z webu výrobce; každý typ má svou kategorii.
- 29. 11. Plný disk serveru: clipboard do RDP nefungoval a odpověď mServeru byla prázdná (0 B) → příkaz se nezapsal. Po uvolnění místa poslat znovu a ověřit.
- 29. 11. Řidítka SystemBar Aero: tři naše karty mimo master + kopírovaný EAN a Velikost z jiné velikosti; duplicitní karty z Aspire → do koše (smí se bez ptaní). Chybějící karty značky ležely v Eshop kategoriích s vypnutým Internetem, ne v importu.
- 29. 11. Fizik: výběrová stránka publikovaná omylem jako nová kopie bez databáze → volby se neuložily; vždy publikovat s `url`. Duplicitní sedla Argo X z feedu (druhý EAN z jiné továrny) → Tomáš: do koše.
- 29. 11. Fizik tretry: „jen aktuální modely“ = podle produktů na fizik.com po barvách (Aubergine, Navy, Pink… vyřazeny).
- 29. 11. Fotky z feedu s nápisem „Embargo“ (Fizik Aeris R1 Light) nahradit čistou fotkou z webu výrobce (galerie CSV `Kod;Obrazky`), jinak vypnout.
- 29. 11. „Seskupení“ u Tomáše může znamenat barevné „Varianty“ (skript vyhledávání), ne master s velikostmi – doptat se, když není jasné, o čem mluví.
- 30. 11. Peaty's: karty 80 mm Black/Jade (Fast Flow) existovaly s vypnutým Internetem – před označením „neaktivní“ vždy dohledat kartu v Pohodě (SQL `SKz.Nazev LIKE`) a zkontrolovat sklad/cenu. Barevné „Varianty (N)“ se u Peaty's netvořily kvůli apostrofu v názvu (skript hledal značku „Peatys“) – opraveno v build_index.py; gripy Monarch (Knurl/Mushroom, Thin/Thick) a Fast Flow MX jsou jiné výrobky, Gift Packy nespojovat (rozdelit.json). Tomáš tomu říká „Varianty (N)“.
- 30. 11. Peaty's galerie: do galerie barevné/designové varianty NIKDY nedávat společné fotky, na kterých je jiná barva nebo design (bidony Fidlock, ventilky, objímky, sedla) – zákazník pak neví, jak výrobek vypadá. Společná fotka jen u karty, jejíž barvu ukazuje; přehled všech barev vedle sebe (např. všechny barvy ventilků) v galerii zůstat smí (Tomáš 30. 11.).
- 30. 11. Varianty (N) u bidonů: objem na konci názvu („… Sunrise Clear 600 ml“) skript bral jako jiný model → v build_index.py se v kategorii Bidony společný objem na konci ignoruje; různé objemy zůstávají samostatné výrobky.
- 30. 11. Uvex: podkategorie podle modelů jako u Giro/POC (helmy: Rise, Race 7, Gravel X, Finale 2.0, Quatro, React, Ravage, Revolt, Renegade; brýle pod typem skel: Uvex Pace Stage, Uvex Sportstyle…). Karty jsem přesunul dřív, než se kategorie zapnuly → ~60 % produktů bylo do další synchronizace 404. Příště nejdřív Nahrávat na eshop, pak přesun. Galerie CSV: URL oddělovat středníkem, čárka galerii vymaže. Strom v BSADMIN: filtr přepsat přes End + Shift+Home (Ctrl+A blokuje kontrola), po zapnutí se pořadí uzlů může změnit – po každém kliknutí znovu přiblížit strom.
- 1. 12. Peaty's ventilky 42/60/80 mm: délky/velikosti se neseskupují přes mastery v BSADMIN, ale funkcí „Varianty“ (Tomáš: „to se neřeší přes mastery přece“).
- 4. 12. Apidura (BikeBrothers, podle Ceníky\BikeBrothers\VYBER.md): feed BB nemá kategorie, jen „Značky | X“ a mastery bez EAN (`mastergroup`) – mastery se nezakládají, karty jen pro položky s EAN. Párování: kód „BB“+kód BB, pak EAN. Nové karty přes mServer rovnou do cílové kategorie s Internet false, MOC = round(cena_bez_dph_moc × 1,21), nákupní = VOC; Internet až po importu galerie. Generace Expedition: BB píše „NEW“ u nové řady 2024/26 – „NEW“ v názvu nechat, jinak by se nová a stará karta (Expedition Saddle Pack 9 L) jmenovaly stejně. Web výrobce je WooCommerce: seznam `apidura.com/wp-json/wc/store/v1/products?per_page=100`, texty a fotky ze stránky produktu; video `…-product-presentation.mp4` má 51 z 56 řad → video nahoře. Galerie z feedu BB (cdn.b2b.bikebrothers.cz); u Expedition Handlebar Pack 9 l jsou ve feedu i fotky GPS Mount/Accessory Arm – vyřadit. Fotky-FTP 7 souborů z 730 nenahrál (zůstaly 404) – stačilo je zkopírovat pod novým jménem (`…-3b-g.jpg`) a opravit galerie CSV. Velký balík souborů na KANCL: ZIPy po 22 MB do Fotky\<Značka>\prace a rozbalit přes device_bash (podsložku Fotky-FTP nenahrává).
- 4. 12. Exposure Lights (BikeBrothers): 18 nových karet BB0002928–45 (ID 191696–191713) mServerem rovnou do SKLAD/Eshop/Příslušenství/Světla (id 146, web c146) jako Knog – bez podkategorie značky; světla s recyklačním příspěvkem „Světla“ (typ:id 5). Názvy jako u Knogu: „světlo Exposure <model> přední|zadní|přední a zadní“, držáky „držák/adaptér Exposure …“. Web výrobce je Shopify (`/products/<handle>.js`, specifikace z tabulky „Technical Specifications“ na stránce, první sloupec = produkt). Videa jen na YouTube → bez videa. Tomáš: karty technologií musí mít VŠECHNY fotku a stejnou šířku – mix karet s fotkou a bez fotky a flex roztažení poslední karty vypadá rozházeně → karty v `display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr))`. Sada Montáž má mít fotky držáků (u Exposure snímky z GIF „Mounting-Options-…“ – vybrat jen držáky, které prodáváme) a odkazy na naše karty držáků. Tabulky programů z webu výrobce oříznout (bílé okraje). Soubor na FTP se nepřepisuje → změněný obrázek vždy pod novým jménem. České návody (Google Disk BikeBrothers „Návody Exposure Lights“, seznam přes `drive.google.com/embeddedfolderview?id=…`, stažení `drive.usercontent.google.com/download?id=…&export=download`) přejmenované do Fotky\Exposure a odkazy v 5. Eshop popisu = záložka „Návod k použití“. Text a SEO kategorie Světla doplněny o Exposure (meta popis měl ještě 2 500 Kč a Lezyne).
- 4. 12. Brašny rozděleny podle použití (vzor bikebrothers.cz): pod SKLAD/Eshop/Příslušenství/Kapsičky a brašny/Brašny (1344) nové kategorie Podsedlové brašny 3028, Rámové brašny 3029 (i celorámové, na spodní trubku, aero), Brašny na horní rámovou trubku 3030, Řídítkové brašny 3031 (i k představci, food pouch, na přední nosič), Doplňky k brašnám 3032 (košíky, adaptéry, držáky, brašny na košík/vidlici). Postup: str:storage → v BSADMIN Nahrávat na eshop → teprve pak přesun karet (stk:storage typ:id) → SEO titulek a popis v Editoru kategorií (text vkládat přes schránku, diakritika prošla). Parametrický filtr se dědí z Brašny. Musette a Packable Backpack patří do Batohy (1299). Na webu do ~40 min.
- 4. 12. Silca (BikeBrothers, VYBER.md): 213 položek feedu, 181 skutečných (mastery = kód, který je jinde jako `mastergroup` doplněný nulami na 7 znaků). 20 stávajících karet BB… opraveno (názvy, ceny = round(MOC × 1,21), chemie z Řetězů do Maziva 59 / Čištění 1115 / Bezdušové tmely 1001), 76 nových karet ID 191772–191847. Cenu měnit jen při rozdílu > 5 Kč (zaokrouhlení). Pláště po vzoru Maxxis: Pláště/Gravel/Silca (3038)/Protocol RCG-1 3033, RCG-3 3034, RCG-4 3035; Silniční/Silca (3040)/Protocol RCR 3036; MTB/32"/Silca (3039)/Protocol RCG-3 3037 – v str:storage uvozovku v kódu `32"` psát `&quot;` (jinak chyba schématu). Duše: kategorie SKLAD/Eshop/Komponenty/Duše existuje (Silniční 56, Gravel/Cyklokros 44, 29" 74…), ale na webu je vypnutá – karty tam, Internet až s Tomášem. Brčka Silca (merch) na web ne. Galerie z feedu BB (obrázky pod 480 px vynechat, „Tour test“ s jinou barvou omotávky vyřadit), fotky do popisů ze silca.cc/products.json. BSADMIN: zaškrtnutí Nahrávat na eshop u nadřazené kategorie se dotáže „Nastavit příznak i v podkategoriích?“ → Ano zapne celý podstrom. SEO v Editoru kategorií: computer_type jde přes schránku a při rychlém sledu se do Popisu vložil text Titulku – mezi poli čekat 1–1,5 s a po zápisu zkontrolovat. KANCL: na Mac přepnutý chat neumí ovládat Windows App bez souhlasu – práci na serveru dělat přes KANCL (okna.ps1 Relace, pak screenshot).
