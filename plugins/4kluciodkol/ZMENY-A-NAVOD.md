# Skilly Claude – 4 KLUCI OD KOL

Od 30. 11. 2026 jsou skilly (plugin marketplace „4k-skilly“) v repozitáři **TOMODKOL/eshop-4k** – složky `.claude-plugin/` a `plugins/4kluciodkol/`. Starý repozitář TOMODKOL/4k-skilly se už neaktualizuje. Důvod: naplánované úlohy mají přístup jen k eshop-4k.

Soukromý repozitář. Jediný zdroj skillů **bsadmin**, **popisy-produktu** a **pohoda** pro všechny v 4 KLUCI OD KOL, kdo pracují s Claude.

## Instalace (jednou)
1. V aplikaci Claude: **Customize → Plugins → Add → Add marketplace** a zadat `TOMODKOL/eshop-4k`.
2. U pluginu **4kluciodkol** kliknout **Install**.
3. Pokud máte stejné skilly nahrané v účtu (Customize → Skills), vypněte je, ať nejsou dvakrát.

## Aktualizace
Aplikace kontroluje aktualizace sama. Ručně: Customize → Plugins → u marketplace **4k-skilly** (zdroj TOMODKOL/eshop-4k) kliknout **Update**.

## Pravidla pro úpravy
- Skilly mění Otík (Claude Tomáše). Večerní kontrola skillů (po–so 20:13) doplňuje nová pravidla z Tomášovy paměti přímo do `main` a pošle mu přehled změn.
- Kolegové (jejich Claude) posílají vylepšení jako **pull request** do větve, nikdy přímo do `main`.
- Při každé změně zvýšit `version` v `plugins/4kluciodkol/.claude-plugin/plugin.json` i v `.claude-plugin/marketplace.json` (kořen eshop-4k) a stručně zapsat změnu níže.
- Hesla, tokeny ani čísla účtů sem nepatří.

## Změny
- 1.0.0 (26. 11. 2026): první verze – Tomášovy skilly z 26. 11. + doplnění z importu POC (kontroly před/po importu, Roboti, kontrola fotek) od Ondry.
- 1.0.1 (26. 11. 2026): pohoda – samostatnost u B2B portálů (nastav-udaj.ps1), karty v !Importy jen navrhnout k přesunu, Agora/Peak Design párovat podle EAN na karty z OneFive, ZOOKEE; bsadmin – dočasně větší obrázky ve výpisech, Výrobce za Cenou ve filtru, „Na objednávku“ se nezobrazuje, přihlašovací údaje přes pomocníka.
- 1.0.2 (26. 11. 2026): test automatické aktualizace (bez změny skillů).
- 1.0.3 (26. 11. 2026): bsadmin – master jen u produktů s více variantami (velikosti), barvy jsou samostatné produkty.
- 1.0.34 (29. 11. 2026): bsadmin – postup přípravy značky z feedu (priprava-znacky.md), jak se dorozumíváme, deník poučení.
- 1.0.35 (30. 11. 2026): bsadmin – názvy jen z údajů dodavatele, kód u náhradních dílů, barvy nepřejmenovávat, fotky Aspire až po zapnutí Internetu.
- 1.0.36 (30. 11. 2026): skilly přesunuty do repozitáře TOMODKOL/eshop-4k (marketplace „4k-skilly“ se přidá znovu z TOMODKOL/eshop-4k).
- 1.0.40 (30. 11. 2026): bsadmin – SRAM z Aspire (kód dílu v názvu, značka „Sram“), staré duplicitní karty do koše jen bez skladu a bez letošního pohybu.
- 1.0.44 (1. 12. 2026): pohoda – „marže“ = přirážka, data starších let přes 4K EXPORT DAT Z POHODY, textově prodané položky a výdejky, ceny servisu v členění Práce; bsadmin – PDF faktury zákazníkům denně ve 20:00, náhledy výpisu 800 px, test Elasticsearch, práce na webu neobjednávat u BSSHOP.
- 1.0.47 (2. 12. 2026): pohoda – faktury Aspire s mřížkou velikostí, Merrell přes Aspire nenavádět, Wahoo B2B jen při faktuře a přístup přes nastav-udaj.ps1; bsadmin – délky/velikosti bez masteru řeší „Varianty“, ne mastery.
- 1.0.48 (2. 12. 2026): pohoda – Wahoo: prodejní cena nové karty ne pod MOC EUR × kurz, ceny na českém trhu, konečnou cenu určuje Tomáš; přecenění jen u položek z faktury.
- 1.0.49 (2. 12. 2026): pohoda – Wahoo: stahování dat z B2B skriptem wahoo.ps1 a pravidlo pro ceny.
- 1.0.50 (2. 12. 2026): bsadmin – práce na webu neobjednávat u BSSHOP, když to jde udělat sami.
- 1.0.51 (2. 12. 2026): pohoda – N Distribution: data pro karty z n1shop.cz, platba GoPay kartou.
- 1.0.53 (3. 12. 2026): pohoda – sklad KOMIS je konsignace (ne vlastní zásoba, ne do inventury; Cannondale od ASPIRE), Cyklospeci vlastní sklad; GLS zásilku skript jen připraví, štítek z MyGLS, FV až po tisku; splátky půjčky společníka = financování; export dat i pod účtem Oty do Pomocnik\Analytika.
- 1.0.58 (4. 12. 2026): bsadmin – zboží skladem u nás nebo u dodavatele nikdy do koše (u duplicitní karty z feedu jen velikosti, které má naše karta), výběr značek Schindler (Knog, ESIgrips; seznam „jen opravit“) a BikeBrothers (Silca, Apidura, Exposure; nové značky až s první fakturou); pohoda – chybějící karty při příjmu zboží (Internet vypnutý, kategorie, popisy, master, parametry, pak Internet), ARIGA (Fenix).
- 1.0.61 (5. 12. 2026): pohoda – faktura za prodaný komis (oprava ceny v příjemce, hodinový běh ji smí udělat sám), SIDI nově od Schindleru, kódy Schindleru bez předpony, složka Ceníky/<rok>/<Dodavatel>; bsadmin – úklid karet z feedů do koše (všechny feedy, ochrana letos+loni, Archiv, robot), roboti dostupnosti BB/Progress/Schindler à 2 h, Akční MOC Schindleru.
- 1.0.66 (7. 12. 2026): pohoda – recyklační příspěvek u elektro karet vždy, helmy/brýle (návod papírově, prohlášení odkazem, upozornění při prodeji), objednávky v EUR a meze XML (storno při ručním Vyřízeno, chyba 114), kdo dodává Whyte/Chromag/Sahmurai/Enduro/Gobik, cenovky jen na vyžádání; bsadmin – feedy Cyklospeciality, Rascal a výběr Osprey, Giro starý design mimo Varianty, skryté parametry Specifikace, GPSR Wahoo, návody v e-mailech, malé cenovky QL-700, hlídač; popisy – videa se zvukem a českými titulky.
- 1.0.69 (8. 12. 2026): pohoda – slevy a zpětné bonusy po nákupu do VNC (příjemka −X/+X, způsob B), zpětný bonus Aspire čtvrtletně, faktury Meta a Google Ads (přes Vilman) navádí Claude, Enduro i od Protocycles, Agora bez feedu; bsadmin – vlastní galerie přes celou obrazovku (web/galerie).
- 1.0.73 (9. 12. 2026): bsadmin, pohoda – Hlídač novinek a cen přestěhován do 4K Admin (client.4kluciodkol.cz/admin/hlidac): volby a stav zpracování v databázi Clientu, API /api/hlidac/vyber a /api/hlidac/zpracovani pro Otíka.
- 1.0.76 (9. 12. 2026): pohoda – data nových karet Garmin z B2B dealers.garmin.com, staré karty Enduro EB… dohledat na endurobearings.cz/shop; bsadmin – přeškrtnutá cena šikmo zleva zdola doprava nahoru (asi −14°).
- 1.0.81 (10. 12. 2026): bsadmin – anglické prohlášení o shodě: český překlad + originál v jednom PDF (česky první), jeden odkaz pro zákazníka.
- 1.0.86 (12. 12. 2026): bsadmin – tlačítko „Zpracovat výběr“ v Hlídači spouští zpracování přímo (kdokoli, poznámka pro Otíka, průběh v Hlídači, bez přihlašování do Clientu), pravidlo pro kola Aspire NON_STANDARD (popis + upozornění, nákup + 20 %, Neaktualizovat ceny); popisy – odkaz na něj.
- 1.0.87 (13. 12. 2026): bsadmin – roboti Aspire (Products, Availability, stažení obrázků) párují podle kódu místo EAN, zakládají i položky bez EAN; důsledky pro karty, postup zkoušky definice náhledem.
- 1.0.88 (14. 12. 2026): bsadmin – název začíná skutečným typem (náhradní díly podle dílu, ne předpona z feedu), velikost plášťů na konec; popisy – fotky odsunuté videem zůstávají, servisní rámové sety Cannondale 2 roky záruka, díly a komponenty SRAM (rozkres v popisu i galerii, top popisy, zmínka o našem servisu odpružení); pohoda – H&S Bike-Discount jako dodavatel zboží.
- 1.0.90 (15. 12. 2026): pohoda – DDPP k vydaným zálohám s vazbou na likvidaci zálohy (5Bp); rutina plateb faktur dodavatelů Po/St/Pá (hromadný příkaz Oberbank .cfd).
- 1.0.93 (17. 12. 2026): pohoda – Činnost (zdroj zákazníka) nesou i prodejky e-shopu, nejen objednávky a faktury.
