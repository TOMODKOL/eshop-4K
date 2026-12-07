# Kód webu 4kluciodkol.cz

Kopie kódu, který jde do BSADMIN. Před každou změnou na webu si ulož zálohu toho, co tam je teď.
Stav nasazení a rozhodnutí jsou v dokumentu „E-shop 4K – stav a rozhodnutí“ (odkaz v ODKAZY.md).

| Složka / soubor | Co to je | Kam patří v BSADMIN |
| --- | --- | --- |
| **Pravidlo** | Soubory v `css/` a `skripty/` jsou **přesná kopie toho, co je teď v BSADMIN** (ověřeno 26. 11. 2026 porovnáním délky a obsahu). Každou změnu na webu hned zapsat sem; staré verze jsou v historii gitu, ne jako další soubory. | |
| `css/4K-detail-produktu-specifikace.css` | Záložka Specifikace a tabulka parametrů pod popisem | Internetový obchod → Stylesheety → „4K – detail produktu“ (pořadí 0) |
| `css/4K-novy-detail-produktu.css` | Nový detail produktu (v8.2.1 z 5. 11. + dlaždice velikostí a šikmá cena 6. 11. + záložky Popis/Tabulka velikostí 26. 11.) | Stylesheety → „4K – Nový detail produktu“ (pořadí 10) |
| `css/4K-popisy-na-mobilu.css` | Popisy na mobilu: fotky v rozbalovacích sadách ve 2 sloupcích | Stylesheety → „4K - popisy na mobilu“ (pořadí 20) |
| `css/4K-black-friday-menu.css` | Black Friday v hlavním menu (po akci vypnout) | Stylesheety → „4K - Black Friday menu“ (pořadí 30) |
| `css/4K-ucet-zakaznika.css` | Účet zákazníka (objednávky, faktury) | Stylesheety → „4K – účet zákazníka“ (pořadí 40) |
| `css/4K-vypis-produktu.css` | Výpis kategorie: filtr, mřížka, řádkový výpis, stránkování | Stylesheety → „4K – výpis produktů“ (pořadí 50) |
| `css/4K-sirka-webu.css` | Šířka webu: obsah do 1600 px (okraj min. 40 px) místo 1260 px, výpis 4 sloupce od 1400 px; mobil a tablet beze změny (1. 12. 2026) | Stylesheety → „4K – šířka webu“ (pořadí 60) |
| `css/4K-mobilni-hlavicka.css` | Mobil do 767 px: okraje 16 px, tmavá tlačítka 44 px v hlavičce, vzhled pruhu kategorií (1. 12. 2026) | Stylesheety → „4K – mobilní hlavička“ (pořadí 70) |
| `skripty/` | Části Uživatelského obsahu → Zápatí → 2. obsah → Responsivní, v tomto pořadí: `zapati-zacatek-odkazy-a-bf-popup.html`, `4K-vymena-skript.txt`, `4K-ceny-velikosti-skript.txt`, `4K-ucet-skript.txt`, `zapati-hledani-loader.html`, `4K-filtr-skript.txt`, `4K-ostrejsi-nahledy.txt` (od 1. 12. 2026 jen řádkový výpis; mřížka má od BSSHOP náhledy 800 px), `4K-tabulka-velikosti-odkaz.txt` (od 1. 12. 2026: odkaz „Tabulka velikostí“ u dlaždic velikostí, otevře tabulku v okně nad stránkou), `4K-pruh-kategorii-skript.txt` (od 1. 12. 2026: na mobilu poskládá pod hlavičkou posuvný pruh kategorií z menu ☰ a dorovná mezeru pod pevnou hlavičkou), `4K-vanoce-popup-2026.html` (od 1. 12. 2026 vánoční pop-up „vrácení do 15. 1.“, ukazuje se do 24. 12.; po akci smazat), `4K-vanoce-pruh-detail-2026.html` (od 1. 12. 2026 – vánoční pruh na detailu produktu pod výběrem velikosti / u ceny a „Vrácení až do 15. 1. 2027“ v rámečku dostupnosti, do 24. 12.; po akci smazat), `4K-specifikace-uklid.txt` (od 5. 12. 2026: v záložce Specifikace skryje nic neříkající parametry z feedu Aspire – Kartonové množství, Ročník, Platforma, SKU, Typ produktu, Kategorie ND, Podkategorie ND, „*“; údaj GPSR přejmenuje na „Výrobce / odpovědná osoba v EU“ a dá na konec; když nic jiného nezbude, záložku skryje a GPSR ukáže drobně pod popisem; od 6. 12. 2026 navíc doplní pod popis blok „Výrobce / odpovědná osoba v EU“ podle značky (od 7. 12. 2026 i u karet s řádkem GPSR z feedu Aspire – výrobce podle značky, odpovědná osoba z řádku GPSR, když je to jiná firma; řádek ve Specifikaci zůstává) – data v tabulce ZNACKY ve skriptu, zdroj tabulka GPSR v Claude Sheets, viz ODKAZY.md; od 6. 12. 2026 u chemie klasifikované jako nebezpečná přidá nad tento blok „Bezpečnostní upozornění (podle štítku výrobku)“ – H věty slovy podle čl. 48 odst. 2 CLP, bez symbolů; data v CHEMIE/HVETY ve skriptu podle kódu výrobku (JSON-LD sku), zdroj záložka Chemie v tabulce GPSR). Editor BSSHOP při uložení mění `\u00a0` apod. na skutečné znaky – obsah je stejný. | Zápatí – jen se souhlasem Tomáše |
| `popisy/` | Vzorový popis produktu (kolo SuperSix EVO LAB71) | Popis produktu v režimu zdrojového kódu |
| `emaily/` | Master šablona, potvrzení objednávky, vratka, newsletter | Šablony e-mailů BSSHOP / Pohoda |
| `kategorie/` | Texty kategorií (HTML) | Zásoby → kategorie → text |

Testovat na šířce 1440 px (počítač) a 390 px (mobil).
