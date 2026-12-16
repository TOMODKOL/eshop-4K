# Návody Wahoo (CZ) – zdroje

Dovozce Wahoo do ČR jsme my, takže české návody píšeme sami (vlastními slovy podle podkladů Wahoo, ne doslovný překlad).

- `obsah.py` – texty návodů (pedály Speedplay, kufry a kryty, KICKR CORE/CORE 2, BIKE, ROLLR, HEADWIND, DESK)
- `gen.py` – PDF A4, FK Screamer + Good Sans, logo 4K (fonty a logo z `Pomocnik/Podklady pro Claude`)
- `gen_doc.py` – informativní české překlady prohlášení o shodě; spojují se s anglickým originálem do jednoho PDF `*-cz-en.pdf` (česky první)

Spuštění: `python3 gen.py <výstupní složka>` (cesty k fontům a logu upravit v hlavičce `gen.py`).

Výstupy: `D:\Pomocnik\navody\pdf\Wahoo` na KANCL (odkazy v e-mailu s dokladem přes mapu `D:\Pomocnik\navody\navody-mapa.json`; složka OneDrive `Pomocnik/Navody` je jen kopie a doklady ji nečtou) a `Pomocnik/Fotky/Wahoo` (robot je nahraje na FTP → `https://cdn.4kluciodkol.cz/data/user-content/Obr%C3%A1zky/Eshop/Wahoo/…`). Na webu je odkazuje 5. popis (`Popis5`, záložka „Návod k použití“). Robot FTP soubory nepřepisuje – změněné PDF ukládat pod novým názvem.
