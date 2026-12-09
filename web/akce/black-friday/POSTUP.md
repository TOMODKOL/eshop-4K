# Black Friday – zapnutí a vypnutí na webu

Black Friday na webu nemá vlastní slevy ani vlastní kartu. Je to jen jiný vzhled standardního **Výprodeje** (příznak Flag03 v Pohodě/BSADMIN). Ceny jsou v Pohodě (cenová akce BLACK FRIDAY bez data konce, viz skill pohoda) a při vypnutí vzhledu na webu se nemění.

Vypnuto 9. 12. 2026 (Tomáš: štítek Výprodej po akci nezapínat, filtr se jmenuje zase Výprodej, položku menu deaktivovat a nechat na příští rok).

## Z čeho se Black Friday na webu skládá (5 částí)

| # | Co | Kde v BSADMIN | Zapnout na akci | Vypnout po akci |
|---|---|---|---|---|
| 1 | **Štítek „BLACK FRIDAY“ na produktech** (černý se žlutým písmem) | Nastavení → **Akční ikony** → řádek „BLACK FRIDAY“ (Akční příznaky = Výprodej, pořadí 6) → tužka → **Povoleno** | Povoleno ✔ → Uložit a zavřít | Povoleno ✘ → Uložit a zavřít |
| 2 | Štítek „Výprodej“ (výchozí ikona téhož příznaku) | Akční ikony → řádek „Výprodej“ (pořadí 4) | Povoleno ✘ (jinak by byly dva štítky) | **nechat vypnuté** – Tomáš 9. 12. 2026: štítek Výprodej na webu nechceme, slevu ukazuje žlutý štítek „-xx %“ |
| 3 | **Filtr: tlačítko „Výprodej“ přejmenované na „BLACK FRIDAY“** | Hlavní CSS: Nastavení → Nastavení aplikace → zaškrtnout „zobrazit expertní nastavení“ → Vlastní HTML (pro pokročilé) → první „Upravit…“ (Všechny stránky) → záložka **Vlastní CSS styly** | vložit na konec obsah `bf-hlavni-css.css` → OK | smazat ten blok (`/* 4K – filtr Výprodej přejmenovat…` do konce) → OK |
| 4 | Filtr: černožlutá barva tlačítka | Internetový obchod → Stylesheety → „4K – výpis produktů“ (50) | vložit `bf-vypis-produktu.css` za blok „Výprodej (flag03)“ (musí být až za ním, aby ho přebil) → Uložit a zavřít (zkontrolovat změnu Délky) | smazat ty 4 řádky + komentář. Bez BF je tlačítko Výprodej žluté jako štítek slevy, zapnuté černé (od 9. 12. 2026, trvale ve stylesheetu) |
| 5 | **Položka BLACK FRIDAY v menu** (virtuální kategorie podle příznaku Výprodej, 43 podkategorií, URL `/black-friday-c2130/`) + černé pozadí položky a černý rozbalovací panel (oboje ve stylesheetu „4K - Black Friday menu“) | a) Sklad → Zásoby → strom Sklad/Eshop/**BLACK FRIDAY** → pod stromem **Nahrávat na eshop**; b) Stylesheety → „4K - Black Friday menu“ (30) → Aktivní | a) ✔, dotaz „Nastavit příznak i v podkategoriích?“ → Ano; b) Aktivní ✔ | a) ✘ → Ano (i podkategorie); b) Aktivní ✘. Kategorii **nemazat** – zůstává na příští rok i s ikonami podkategorií (`/Ikony/bf-*.jpg`). |

Další věci, které k BF patří, ale vypínají se samy nebo jinak:
- **Pop-up BF** – `web/skripty/zapati-zacatek-odkazy-a-bf-popup.html` (Zápatí → 2. obsah), má vlastní datum konce ve skriptu.
- **Mobilní pruh kategorií** – položku obarví sám skript `4K-pruh-kategorii-skript.txt` (třída `cs_blackfriday` → `k4-bf`, styl v „4K – mobilní hlavička“). Když je kategorie vypnutá, v menu není a nic se neobarví.
- **Řádek `.blackFriday` na začátku hlavního CSS** (písmo FK Screamer pro ikonu) může zůstat, nic nedělá.
- **Newsletter** – `web/emaily/newsletter-black-friday.html`.
- **Ceny** – cenová akce v Pohodě; slevu lze po BF jen prohlubovat (pravidlo 30 dní), nikdy nezvedat a znovu snižovat.

## Kontrola po přepnutí
- Hlavní CSS a stylesheety platí hned (na webu do minuty, kontrola: `Resource.ashx?key=usercss_all…` už/opět obsahuje „BLACK FRIDAY“).
- Akční ikony platí hned (výpis https://www.4kluciodkol.cz/black-friday-c2130/ – počítat štítky).
- Kategorie v menu se změní po robotu Synchronizace zásob (do 30 min).
- Před vypnutím kategorie ověřit, kam vedou reklamy (Google/Facebook) – adresa `/black-friday-c2130/` po vypnutí nefunguje.

## Psaní do BSADMIN přes vzdálenou plochu
`computer_type` jde přes schránku a server vloží starý obsah schránky (místo „black“ se napsalo „aaaaa“). Krátké texty (filtry) psát po jednotlivých klávesách.
