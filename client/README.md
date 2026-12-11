# client.4kluciodkol.cz

Jedna aplikace pro zákazníky i pro nás:

- **pro zákazníky:** vrácení, výměna velikosti a reklamace zboží z e-shopu. Později stav zakázky ze servisu a rezervace.
- **pro prodejnu a servis:** přehled vratek a reklamací. Později servisní zakázky s kalendářem.

Moduly se zapínají v `config/config.php` (`modules`). Nedokončený modul nikdo neuvidí.

## 4K Admin (od 9. 12. 2026)

Client je jeden portál pro všechny nástroje kolegů. Pravidlo: každý nový nástroj pro kolegy je modul tady, chat jen na jednorázové věci.

- Registr modulů je v `app/core/App.php` (`MODULES`: název, adresa, popis). Moduly: vratky, hlidac, cenovky, servis.
- Po přihlášení vidí kolega na `/admin` dlaždice jen těch modulů, ke kterým má přístup. Stejně tak menu nahoře.
- Přístup se nastavuje v části Kolegové: zaškrtnutí modulů u každého kolegy. Správce vidí všechny zapnuté moduly.
- Trasy modulu chrání `Auth::require('<modul>')`, správu `Auth::require('admin')`.
- Stávající kolegové dostali při aktualizaci databáze (v18) přístup k Vratkám.

Stav 20. 11. 2026: hotový základ a modul **Vratky** (fáze 1). Zatím běží jen na zkoušku, na serveru ještě není.

## Modul Chatbot (od 11. 12. 2026)

Online pomocník na e-shopu, jako chetty.ai. Odpovídá zákazníkům v chatu vpravo dole na www.4kluciodkol.cz.

- **Mozek:** Claude API s nástroji (`app/modules/chatbot/Bot.php`):
  - `hledat_zbozi`: hledání na e-shopu, jen skladem a skladem u dodavatele;
  - `detail_zbozi`: velikosti, dostupnost a cena podle stránky zboží;
  - `stav_objednavky`: číslo objednávky nebo faktury a e-mail, data z tabulky `orders` (faktury z Pohody), číslo zásilky a odkaz na sledování;
  - `predat_kolegum`: e-mail na eshop@ s celým rozhovorem, Reply-To je zákazník.
  - `nacist_stranku`: živý text stránek www.4kluciodkol.cz (obchodní podmínky, servis, kontakt…), `Web.php`, cache hodinu;
  - `dostupnost_u_dodavatele`: zboží ve feedech dodavatelů z tabulky `supplier_items` (`Suppliers.php`). Plní ji `deploy/dodavatele-client.ps1` na KANCL (`D:\Pomocnik\dodavatele-client.ps1`, úloha `\Pomocnik\Dodavatele-chatbot` denně 6:25) z původních feedů v OneDrive Pomocnik\Ceníky: Aspire (po velikostech), BikeBrothers, Progress, Schindler, Cyklomax, Cyklospeciality, Rascal, Levelsport. Asi 50 tisíc položek, `POST /api/sync/dodavatele`.
- **Znalosti:** výchozí text v `app/modules/chatbot/znalosti.md` (obchodní podmínky, doprava, servis, služby prodejny). Kolegové ho mění v 4K Admin → Chatbot → Nastavení a znalosti. Prázdné pole znamená výchozí soubor.
- **Pravidla chování:** `app/modules/chatbot/views/prompt.php`.
- **Karty zboží:** model píše `[[p:URL]]` nebo `[[p:URL|velikost]]` a widget z toho udělá kartu s fotkou a cenou. Karta se ukáže jen pro zboží, které pomocník v rozhovoru opravdu našel.
- **Košík:** karta s ověřenou velikostí (nebo zboží bez velikostí) má tlačítko „Do košíku“. BSSHOP hlídá „Koupit“ zabezpečeným požadavkem vázaným na stránku, proto widget otevře zboží `?vid=<ID zásoby>#k4koupit` a sám klikne na `.PDAddToCart a.buy`. Pak v chatu ukáže potvrzení a odkaz do košíku. Vyzkoušeno 11. 12. 2026 na živém e-shopu.
- **Zdroj:** model dává `[[zdroj:URL]]` a widget ukáže odkaz „Zdroj: Obchodní podmínky“. Názvy stránek jsou ve `Web::PAGES`.
- **Hodnocení:** palce u každé odpovědi (`chat_messages.rating`). Ve statistikách je seznam odpovědí, které nepomohly.
- **Popis zboží:** `detail_zbozi` čte celé záložky produktu (`#PDTabsMaster`: popis, specifikace, tabulka velikostí) přes `Web::productText`.
- **Jazyk okna:** podle prohlížeče čeština, slovenština, angličtina nebo němčina. Pozdrav z nastavení je jen pro češtinu, ostatní jazyky mají vlastní. Model odpovídá jazykem zákazníka.
- **Hlavička okna:** „4 KLUCI → RADÍ“ (FK Screamer, RADÍ obrysově).
- **Widget:** `assets/chat/widget.js` (Shadow DOM, písma 4K). Na e-shop se vkládá do zápatí v BSADMIN:
  `<script src="https://client.4kluciodkol.cz/assets/chat/widget.js" defer></script>`
  Zkušební stránka: `/chat/ukazka`.
- **API pro widget:** `GET /chat/nastaveni`, `POST /chat/zprava`, `/chat/historie`, `/chat/kolegum`, `/chat/hodnoceni`. Posílá se `text/plain` s JSON, takže bez preflightu. Povolené weby jsou v `chatbot.origins`.
- **Administrace:** `/admin/chatbot` (rozhovory, počty, předané dotazy, hodnocení), detail rozhovoru i s použitými nástroji, nastavení.
- **Statistiky** (`/admin/chatbot/statistiky`, za 7/30/90 dní, `Stats.php`):
  - témata dotazů podle slov;
  - kdy zákazníci píšou a kolik mimo otevírací dobu;
  - co hledali a nemáme skladem, nejčastější hledání;
  - zboží, na které z chatu klikli (`POST /chat/klik`, role `click`);
  - podíl předání kolegům a hodnocení;
  - náklady v Kč, přesně z usage každé odpovědi (ceník v `chatbot.price`).
- **Náklady:** `chatbot.daily_limit` (zpráv za den) a `chatbot.per_ip` (zpráv z jedné IP za 10 minut). Systémový prompt jde přes prompt caching.
- **API klíč:** na KANCL `nastav-udaj.ps1 claude_api` (jméno `claude`, heslo = klíč z console.anthropic.com), `nasad-client.ps1` ho vloží do config.php. Bez klíče chatbot nabízí jen formulář pro kolegy a telefon.

## Co umí modul Vratky

**Zákazník:**
- Najde objednávku podle e-mailu a čísla objednávky (8810…) nebo faktury.
- Když číslo nezná, pošleme mu odkaz e-mailem. Odkaz platí 24 hodin.
- U každé položky zvolí vrátit, vyměnit velikost nebo reklamovat, včetně počtu kusů.
  - Doprava a platba se nenabízí.
  - Kusy, které už jsou ve vratce, nejde vybrat znovu.
- Vrácení: zvolí důvod. Výměna: zvolí velikost (podle velikosti v názvu). Reklamace: popis vady a až 6 fotek.
- Doprava: Z-BOX, výdejní místo nebo osobně na prodejně. Poštovné se strhává jen u čistého vrácení zaslaného Zásilkovnou.
- Číslo účtu (jen když se vrací peníze), telefon, poznámka, souhlas s obchodními podmínkami.
- Dostane číslo vratky, podací kód Zásilkovny a stránku se stavem. E-mailem dostane potvrzení a pak e-mail při každé změně.
- Lhůty se počítají z data faktury:
  - vrátit nebo vyměnit lze 21 dní (14 dní + rezerva na doručení),
  - reklamovat lze 24 měsíců.

  Obojí jde změnit v nastavení.

**Prodejna (`/admin`):**
- Každý kolega má vlastní přihlášení. Správce zakládá kolegy v části Kolegové.
- Přehled vratek s počty podle stavu, filtrem a hledáním.
- Detail vratky: položky, fotky vady, zákazník, peníze a lhůta reklamace (30 dní).
- Změna stavu s poznámkou a e-mailem zákazníkovi.
- Ruční vytvoření podacího kódu, když Zásilkovna napoprvé selže.

**Napojení:**
- **Pohoda:** pomocník na KANCL posílá e-shopové faktury na `POST /api/sync/objednavky` (popis formátu je v `app/modules/vratky/Sync.php`).
- **Zásilkovna:** zpětná zásilka s podacím kódem (`createPacketClaimWithPassword`). Zapíná se v nastavení, až bude API heslo.
- **E-maily:** přes SMTP Forpsi ze schránky client@. Dokud není zapnuto, zapisují se jen do `storage/log/mail.log`.

## Nasazení na Forpsi (Webhosting Advanced)

1. Ve Forpsi zapnout PHP 8.x, založit subdoménu `client`, databázi MySQL a SSL. Viz úkol v Todoistu.
2. Nahrát obsah této složky do složky subdomény přes FTP nebo SSH. Složky `app`, `config`, `sql`, `storage` a `bin` jsou zamčené přes `.htaccess`.
3. Zkopírovat `config/config.example.php` jako `config/config.php` a vyplnit:
   - databázi,
   - `app_key` a `sync_token` (`php bin/token.php`, nebo libovolný dlouhý náhodný text),
   - heslo k e-mailu,
   - později API heslo Zásilkovny.

   Hesla vyplňuje jen Tomáš.
4. Otevřít `https://client.4kluciodkol.cz/admin/instalace`. Instalační klíč je `sync_token`. Tím vzniknou tabulky a první správce.
5. Do `storage/` musí mít PHP právo zápisu (fotky, logy).
6. Zapnout `mail.enabled` a zkusit vratku na vlastní e-mail.
7. Zapnout `packeta.enabled`, až bude API heslo.

## Zkoušení na počítači

```
cd client
cp config/config.example.php config/config.php   # nastavit SQLite, viz komentář v souboru
php bin/dev-seed.php                              # tabulky + ukázkové objednávky
php -S localhost:8080 bin/dev-router.php
php tests/unit.php                                # testy logiky
node tests/e2e.js http://localhost:8080 obrazek.jpg vystup/   # celý průchod v prohlížeči
```

## Další fáze

- **Fáze 2:**
  - výměna za jiné zboží: režim výměny na webu a vložení odkazu (`-p{ID}`), data z produktového feedu;
  - zápis reklamací a dobropisů do Pohody (agenda Reklamace, claim.xsd);
  - stav „na cestě“ a „dorazilo“ automaticky podle sledování Zásilkovny.
- **Fáze 3:** platba kartou (GP webpay, čeká se na odpověď GP), případně kredit jako poukaz BSSHOP.
- **Modul Servis:**
  - zakázky a kalendář pro tři servisáky s přetahováním mezi dny a kolegy;
  - později rezervace pro zákazníky.
