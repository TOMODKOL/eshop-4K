# Dokumenty k výrobkům Aspire (Otík, 6. 12. 2026)
# Pro zboží od Aspire, které je na webu 4kluciodkol.cz nebo skladem, dohledá v B2B cyklo.aspire.cz dokumenty
# k výrobku (detail výrobku → Dokumenty k produktu), vybere ty pro zákazníka (návody, záruční listy,
# bezpečnostní listy, GPSR), stáhne jejich kopie do D:\Pomocnik\navody\pdf\Aspire a zapíše tabulku
# D:\Pomocnik\navody\aspire-doc.json. navody-doklady.ps1 pak k prodaným kartám, které nemají vlastní skupinu
# v navody-mapa.json, přidá tyto dokumenty. Na FTP e-shopu se PDF nahraje až při prvním prodeji.
# Anglické návody nad 20 MB vedou rovnou na Aspire; když tam přestanou fungovat, přepne se odkaz na naši kopii
# a přepíšou se i dřívější doklady. Kopie všech PDF a tabulky se zálohují do OneDrive\Pomocnik\Navody.
#   (bez parametrů)  noční běh: nové výrobky a výrobky kontrolované před víc než 30 dny, kopie, přepočet dokladů
#                    z posledních 2 dnů, záloha;
#                    v neděli navíc kontrola odkazů na Aspire
#   -Kar '00101895','00070469'  jen tyto výrobky (číslo karty Aspire)
#   -Max 50          nejvýš tolik výrobků v jednom běhu (0 = bez omezení)
#   -Kontrola        ověří odkazy na Aspire i mimo neděli
#   -BezZalohy       bez kopie do OneDrive
param([string[]]$Kar = @(), [int]$Max = 0, [switch]$Kontrola, [switch]$BezZalohy)
. 'D:\Pomocnik\navody\navody-spolecne.ps1'
$ErrorActionPreference = 'Stop'
$uloha   = 'Navody-Aspire'
$tabF    = Join-Path $NavodyDir 'aspire-doc.json'
$pdfDir  = Join-Path $NavodyDir 'pdf'
$feedF   = Join-Path $Data 'Ceníky\Aspire\Aspire_katalog.xml'
$zalohaD = Join-Path $Data 'Navody'
$base    = $AspireAdresa.TrimEnd('/')
$VelkyKB = 20480      # anglické návody nad 20 MB jen odkazem na Aspire
$StariDni = 30
[Net.ServicePointManager]::SecurityProtocol = 'Tls12'

function Html([string]$s) { [Net.WebUtility]::HtmlDecode(($s -replace '<[^>]+>', ' ')) -replace '\s+', ' ' | ForEach-Object { $_.Trim() } }
function BezDiakritiky([string]$s) {
    $n = $s.Normalize([Text.NormalizationForm]::FormD)
    -join ($n.ToCharArray() | Where-Object { [Globalization.CharUnicodeInfo]::GetUnicodeCategory($_) -ne 'NonSpacingMark' })
}
function Jmeno([string]$href) {   # /Downloads/BIKE_manual_2024_CZ.pdf → bike-manual-2024-cz.pdf
    $f = [Uri]::UnescapeDataString(($href -split '/')[-1])
    $f = (BezDiakritiky $f).ToLower() -replace '[^a-z0-9.]+', '-' -replace '-+', '-' -replace '(^-|-(?=\.))', ''
    return $f
}
function Zdroj([string]$href) {
    $c = $href -split '/'
    $base + (($c | ForEach-Object { if ($_ -eq '') { '' } else { [Uri]::EscapeDataString([Uri]::UnescapeDataString($_)) } }) -join '/')
}

# ---------- tabulka ----------
function NactiTabulku {
    $t = @{ produkty = @{}; dokumenty = @{}; ean = @{} }
    if (Test-Path -LiteralPath $tabF) {
        $j = Get-Content -LiteralPath $tabF -Raw -Encoding UTF8 | ConvertFrom-Json
        foreach ($c in 'produkty', 'dokumenty', 'ean') {
            if ($j.$c) { foreach ($p in $j.$c.PSObject.Properties) { $t[$c][$p.Name] = $p.Value } }
        }
    }
    return $t
}
function UlozTabulku($t) {
    $o = [ordered]@{ aktualizovano = (Get-Date).ToString('s'); produkty = $t.produkty; dokumenty = $t.dokumenty; ean = $t.ean }
    $json = $o | ConvertTo-Json -Depth 8 -Compress
    $tmp = "$tabF.tmp"
    [IO.File]::WriteAllText($tmp, $json, (New-Object Text.UTF8Encoding($false)))
    Move-Item -LiteralPath $tmp -Destination $tabF -Force
}

# ---------- feed Aspire: číslo karty → název, značka, EAN ----------
function NactiFeed {
    $f = @{}
    $txt = [IO.File]::ReadAllText($feedF)
    foreach ($m in [regex]::Matches($txt, '<KatalogPolozka>(.*?)</KatalogPolozka>', 'Singleline')) {
        $b = $m.Groups[1].Value
        $k = [regex]::Match($b, '<KarCislo>([^<]+)</KarCislo>').Groups[1].Value
        if (-not $k) { continue }
        $eans = @([regex]::Matches($b, '<CarKod>([^<]+)</CarKod>') | ForEach-Object { $_.Groups[1].Value.Trim() } | Where-Object { $_ } | Select-Object -Unique)
        $f[$k] = [pscustomobject]@{
            n = [Net.WebUtility]::HtmlDecode([regex]::Match($b, '<Nazev>([^<]*)</Nazev>').Groups[1].Value)
            z = [regex]::Match($b, '<Znacka><Id>([^<]*)</Id>').Groups[1].Value
            e = $eans }
    }
    return $f
}

# ---------- které výrobky: na webu (index vyhledávání) nebo skladem ----------
function CiloveKarty($feed) {
    $kar = @{}
    foreach ($u in 'https://raw.githubusercontent.com/TOMODKOL/eshop-4K/main/web/hledani/kody.json',
                   'https://raw.githubusercontent.com/TOMODKOL/eshop-4K/main/web/hledani/index.json') {
        try {
            $c = (Invoke-WebRequest $u -UseBasicParsing -TimeoutSec 120).Content
            foreach ($m in [regex]::Matches($c, '"(\d{8})(?:-[^"]*)?"')) { $k = $m.Groups[1].Value; if ($feed.ContainsKey($k)) { $kar[$k] = 1 } }
        } catch { Zapis-Log $uloha "Index webu se nenačetl ($u): $($_.Exception.Message)" }
    }
    $nWeb = $kar.Count
    $f = "SKz.StavZ &gt; 0 AND SKz.IDS LIKE '[0-9][0-9][0-9][0-9][0-9][0-9][0-9][0-9]%'"
    $d = MServer @("<lStk:listStockRequest version=`"2.0`" stockVersion=`"2.0`"><lStk:requestStock><ftr:queryFilter><ftr:filter>$f</ftr:filter></ftr:queryFilter></lStk:requestStock></lStk:listStockRequest>") 'aspire-skladem' 600
    foreach ($c in $d.SelectNodes('//*[local-name()="stockHeader"]/*[local-name()="code"]')) {
        if ($c.InnerText -match '^(\d{8})(-|$)' -and $feed.ContainsKey($Matches[1])) { $kar[$Matches[1]] = 1 }
    }
    Zapis-Log $uloha "Výrobky Aspire: na webu $nWeb, s tím co je skladem $($kar.Count)"
    return @($kar.Keys)
}

# ---------- B2B Aspire ----------
$script:ses = $null
function Prihlas {
    $udaj = Nacti-Udaj 'aspire'
    $s = $null
    [void](Invoke-WebRequest "$base/Uzivatel/Prihlaseni?ReturnUrl=%2f" -SessionVariable s -UseBasicParsing -TimeoutSec 60)
    $form = @{ returnUrl = '/'; login = $udaj.UserName; heslo = $udaj.GetNetworkCredential().Password }
    $r = Invoke-WebRequest "$base/Uzivatel/Prihlaseni?ReturnUrl=%2f" -Method Post -Body $form -WebSession $s -UseBasicParsing -TimeoutSec 60
    if ($r.Content -match 'name="heslo"') { throw 'Přihlášení do B2B Aspire se nepodařilo.' }
    $script:ses = $s
}
function B2B([string]$cesta, [string]$json = '') {
    for ($pokus = 1; $pokus -le 2; $pokus++) {
        if (-not $script:ses) { Prihlas }
        try {
            if ($json) {
                $r = Invoke-WebRequest "$base$cesta" -Method Post -ContentType 'application/json; charset=utf-8' -Body ([Text.Encoding]::UTF8.GetBytes($json)) -WebSession $script:ses -UseBasicParsing -TimeoutSec 90
            } else {
                $r = Invoke-WebRequest "$base$cesta" -WebSession $script:ses -UseBasicParsing -TimeoutSec 90
            }
            $c = $r.Content
            if ($c -match 'name="heslo"' -and $c -match 'Prihlaseni') { $script:ses = $null; continue }
            return $c
        } catch {
            if ($pokus -eq 2) { throw }
            Start-Sleep -Seconds 5; $script:ses = $null
        }
    }
}

# najde výrobek v B2B (našeptávač podle EAN, pak podle názvu) → @{ pid; url } nebo $null
function NajdiVyrobek([string]$k, $fz) {
    $hledat = @($fz.e | Select-Object -First 2) + @($fz.n)
    foreach ($h in $hledat) {
        if (-not $h) { continue }
        $ac = B2B '/Katalog/AutoCompleteSearch' (@{ term = $h } | ConvertTo-Json -Compress)
        $pol = @(); try { $pol = ConvertFrom-Json $ac } catch {}
        $it = $null
        foreach ($x in $pol) { if (-not $x.IsCategory -and [string]$x.Id -eq $k) { $it = $x; break } }
        if ($it) {
            $mod = B2B ('/' + $it.FriendlyUrl + '?viewName=IndexDetailModal')
            $polId = [regex]::Match($mod, 'openModal\((\d+)\)').Groups[1].Value
            if ($polId) { return @{ pid = $polId; url = $it.FriendlyUrl } }
        }
    }
    return $null
}

# dokumenty k výrobku → seznam @{ typ; nazev; href; kb }
function Dokumenty([string]$polId) {
    $h = B2B "/Detail/LoadDocuments?polozkaId=$polId&viewName=Documents"
    $vys = @()
    $casti = [regex]::Split($h, '<th(?:\s[^>]*)?>')
    for ($i = 1; $i -lt $casti.Count; $i++) {
        $typ = Html ($casti[$i].Substring(0, [Math]::Max(0, $casti[$i].IndexOf('</th>'))))
        foreach ($m in [regex]::Matches($casti[$i], '<a[^>]*href="([^"]+)"[^>]*>(.*?)</a>\s*</td>\s*<td[^>]*>(.*?)</td>', 'Singleline')) {
            $kb = 0; $mk = [regex]::Match($m.Groups[3].Value, '(\d+)\s*[kK][bB]'); if ($mk.Success) { $kb = [int]$mk.Groups[1].Value }
            $vys += [pscustomobject]@{ typ = $typ; nazev = (Html $m.Groups[2].Value); href = [Net.WebUtility]::HtmlDecode($m.Groups[1].Value); kb = $kb }
        }
    }
    return $vys
}

# ---------- výběr pro zákazníka ----------
function Druh($d) {
    if ($d.href -notmatch '^/Downloads/' -or $d.href -notmatch '\.pdf$') { return $null }
    if ($d.nazev -match '(?i)retail guide|dealer|dashboard|B2B|PPWR|price ?list|ceník|techbook|tech book') { return $null }
    if ($d.typ -match 'Safety Data|Bezpečnostní') { return 'bl' }
    if ($d.typ -match 'Ostatní') { if ($d.nazev -match 'GPSR') { return 'gpsr' }; return $null }
    if ($d.typ -notmatch 'Uživatelské') { return $null }
    if ($d.nazev -match '(?i)z[áa]ru[čc]n|záruk' -and $d.nazev -notmatch '(?i)příruč|návod|manu') { return 'zaruka' }
    return 'navod'
}
function Jazyk($d) {
    $t = $d.nazev + ' ' + [Uri]::UnescapeDataString($d.href)
    if ($t -match '(?i)(^|[^a-z])(cz|cs)([^a-z]|$)|česk|návod|navod_|manuál|uživatel|příruč|záruč|nastavení|tabulka|tlak|hmotnost|podmínk|bezpečnost|skladování') { return 'cs' }
    if ($t -match '(?i)(^|[^a-z])(eng|en)([^a-z]|$)|english') { return 'en' }
    return 'x'
}
$Nazvy = @{ 'Bike Manual CZ' = 'jízdní kolo'; 'E-Bike_battery_management_CZ_SK' = 'péče o baterii elektrokola'
            'Hmotnostní limity kol / Bike weight limits' = 'hmotnostní limity kol' }
function Kratky([string]$n) {
    if ($Nazvy.ContainsKey($n)) { return $Nazvy[$n] }
    if ($n -match '^Manual_([^_]+)_') { return $Matches[1] }
    $s = $n -replace '_', ' ' -replace '(?i)\b(user|owner''?s?|manual|manuál|návod|uživatelský|uživatelská|příručka|guide|CZ|SK|PL|HU|ENG|EN)\b', ' '
    $s = $s -replace '\(\s*[/+,\s]*\)', ' ' -replace '[/+]\s*$', '' -replace '\s+', ' '
    return $s.Trim(' ', '-', '–', '/', '+')
}
# z vybraných dokumentů výrobku popisky tlačítek pro zákazníka
function Popisky($vyb) {
    $odk = @()
    $navCs = @($vyb | Where-Object { $_.druh -eq 'navod' -and $_.jazyk -eq 'cs' }) + @($vyb | Where-Object { $_.druh -eq 'navod' -and $_.jazyk -eq 'x' })
    $navEn = @($vyb | Where-Object { $_.druh -eq 'navod' -and $_.jazyk -eq 'en' })
    foreach ($d in $navCs) {
        $p = if ($navCs.Count -eq 1) { 'Návod k použití' } else { 'Návod – ' + (Kratky $d.nazev) }
        $odk += [ordered]@{ popis = $p; dok = $d.href }
    }
    foreach ($d in @($vyb | Where-Object { $_.druh -eq 'zaruka' })) {
        $odk += [ordered]@{ popis = $(if ($d.nazev -match '(?i)list') { 'Záruční list' } else { 'Záruční podmínky' }); dok = $d.href }
    }
    foreach ($d in @($vyb | Where-Object { $_.druh -eq 'bl' })) { $odk += [ordered]@{ popis = 'Bezpečnostní list – ' + (Kratky ($d.nazev -replace '(?i)safety data sheet', '')); dok = $d.href } }
    foreach ($d in $navEn) {
        $p = if ($navEn.Count -eq 1) { 'Návod k modelu (anglicky)' } else { 'Návod – ' + (Kratky $d.nazev) + ' (anglicky)' }
        $odk += [ordered]@{ popis = $p; dok = $d.href }
    }
    foreach ($d in @($vyb | Where-Object { $_.druh -eq 'gpsr' })) { $odk += [ordered]@{ popis = 'Výrobce a dovozce (GPSR)'; dok = $d.href } }
    return ,$odk
}

# ---------- kopie PDF ----------
function Stahni($tab, [string]$href) {
    $d = $tab.dokumenty[$href]
    $m = Join-Path $pdfDir ($d.soubor -replace '/', '\')
    if (Test-Path -LiteralPath $m) { return $true }
    New-Item -ItemType Directory -Force (Split-Path $m) | Out-Null
    $tmp = Join-Path $env:TEMP ('aspire-' + [guid]::NewGuid().ToString('N') + '.pdf')
    try {
        Invoke-WebRequest $d.zdroj -OutFile $tmp -UseBasicParsing -TimeoutSec 600
        $b = New-Object byte[] 4; $fs = [IO.File]::OpenRead($tmp); [void]$fs.Read($b, 0, 4); $fs.Close()
        if ([Text.Encoding]::ASCII.GetString($b) -ne '%PDF') { throw 'nejde o PDF' }
        Move-Item -LiteralPath $tmp -Destination $m -Force
        $d.stav = 'ok'
        return $true
    } catch {
        $d.stav = 'nedostupny'
        Zapis-Log $uloha "Nestáhl jsem $($d.zdroj): $($_.Exception.Message)"
        if (Test-Path -LiteralPath $tmp) { Remove-Item -LiteralPath $tmp -ErrorAction SilentlyContinue }
        return $false
    }
}

# jen jeden běh najednou (noční úloha i ruční spuštění zapisují stejnou tabulku)
$zamek = New-Object Threading.Mutex($false, 'Global\Pomocnik-Navody-Aspire')
if (-not $zamek.WaitOne(0)) { Zapis-Log $uloha 'Už běží jiný běh, tento končí.'; return }

try {
    $tab  = NactiTabulku
    $feed = NactiFeed
    $dnes = (Get-Date).ToString('yyyy-MM-dd')
    if ($Kar.Count) { $cil = $Kar } else { $cil = CiloveKarty $feed }
    $hranice = (Get-Date).AddDays(-$StariDni).ToString('yyyy-MM-dd')
    $zpracovat = @($cil | Where-Object { $Kar.Count -or -not $tab.produkty.ContainsKey($_) -or [string]$tab.produkty[$_].kontrola -lt $hranice } | Sort-Object)
    if ($Max -gt 0) { $zpracovat = @($zpracovat | Select-Object -First $Max) }

    # EAN → číslo karty (pro karty, jejichž kód není číslo karty Aspire)
    foreach ($k in $cil) { if ($feed.ContainsKey($k)) { foreach ($e in $feed[$k].e) { $tab.ean[$e] = $k } } }

    $n = 0; $nenalezeno = 0; $sDok = 0; $hodiny = [Diagnostics.Stopwatch]::StartNew()
    Zapis-Log $uloha "Ke zpracování: $($zpracovat.Count) výrobků"
    foreach ($k in $zpracovat) {
        $n++
        if ($n % 100 -eq 0) { Zapis-Log $uloha "Průběh: $n z $($zpracovat.Count), $([int]$hodiny.Elapsed.TotalMinutes) min" }
        $fz = $feed[$k]
        if (-not $fz) { continue }
        try {
            $v = NajdiVyrobek $k $fz
            if (-not $v) {
                $nenalezeno++
                $tab.produkty[$k] = [pscustomobject]@{ n = $fz.n; z = $fz.z; kontrola = $dnes; nenalezen = $true; dok = @(); odk = @() }
                continue
            }
            $vyb = @()
            foreach ($d in (Dokumenty $v.pid)) {
                $dr = Druh $d
                if (-not $dr) { continue }
                $j = Jazyk $d
                if ($vyb -contains $d.href) { continue }
                $vyb += $d.href
                if (-not $tab.dokumenty.ContainsKey($d.href)) {
                    $jm = Jmeno $d.href
                    $obsazeno = @($tab.dokumenty.Values | Where-Object { $_.soubor -eq "Aspire/$jm" })
                    if ($obsazeno.Count) { $jm = $jm -replace '\.pdf$', ('-' + ($tab.dokumenty.Count) + '.pdf') }
                    $tab.dokumenty[$d.href] = [pscustomobject]@{
                        nazev = $d.nazev; druh = $dr; jazyk = $j; kb = $d.kb; soubor = "Aspire/$jm"; zdroj = (Zdroj $d.href)
                        odkaz = $(if ($j -ne 'cs' -and $d.kb -gt $VelkyKB) { 'aspire' } else { 'ftp' }); stav = 'nove' }
                }
            }
            $tab.produkty[$k] = [pscustomobject]@{ n = $fz.n; z = $fz.z; pid = $v.pid; url = $v.url; kontrola = $dnes; dok = @($vyb); odk = @() }
            $sDok++
        } catch {
            Zapis-Log $uloha "Výrobek $k ($($fz.n)): $($_.Exception.Message)"
        }
        if ($n % 200 -eq 0) { UlozTabulku $tab }
    }
    UlozTabulku $tab

    # kopie všech použitých dokumentů (FTP až při prodeji)
    $pouzite = @{}; foreach ($p in $tab.produkty.Values) { foreach ($h in @($p.dok)) { if ($h) { $pouzite[$h] = 1 } } }
    $stazeno = 0
    foreach ($h in $pouzite.Keys) {
        $d = $tab.dokumenty[$h]
        if (-not $d) { continue }
        $m = Join-Path $pdfDir ($d.soubor -replace '/', '\')
        if (-not (Test-Path -LiteralPath $m)) { if (Stahni $tab $h) { $stazeno++ } }
        if (Test-Path -LiteralPath $m) {   # skutečná velikost; velké nečeské jen odkazem na Aspire
            $d.kb = [int]((Get-Item -LiteralPath $m).Length / 1KB)
            if ($d.stav -ne 'na-aspire-neni') { $d.odkaz = $(if ($d.jazyk -ne 'cs' -and $d.kb -gt $VelkyKB) { 'aspire' } else { 'ftp' }) }
        }
    }
    # popisky tlačítek pro zákazníka (bez dokumentů, které na Aspire nejsou a kopii nemáme)
    foreach ($k in @($tab.produkty.Keys)) {
        $p = $tab.produkty[$k]
        $ds = @(foreach ($h in @($p.dok)) { $d = $tab.dokumenty[$h]
                if ($d -and $d.stav -ne 'nedostupny') { [pscustomobject]@{ href = $h; druh = $d.druh; jazyk = $d.jazyk; nazev = $d.nazev } } })
        $p.odk = Popisky $ds
    }
    UlozTabulku $tab

    # kontrola odkazů na Aspire (v neděli nebo -Kontrola): nefunkční → naše kopie + přepsat dřívější doklady
    if ($Kontrola -or (Get-Date).DayOfWeek -eq 'Sunday') {
        $prepnout = @()
        foreach ($h in $pouzite.Keys) {
            $d = $tab.dokumenty[$h]
            if (-not $d -or $d.odkaz -ne 'aspire') { continue }
            $ok = $true
            try { $r = Invoke-WebRequest $d.zdroj -Method Head -UseBasicParsing -TimeoutSec 60; if ($r.StatusCode -ne 200) { $ok = $false } } catch { $ok = $false }
            if (-not $ok) {
                $m = Join-Path $pdfDir ($d.soubor -replace '/', '\')
                if (Test-Path -LiteralPath $m) { $d.odkaz = 'ftp'; $d.stav = 'na-aspire-neni'; $prepnout += $d.zdroj }
                else { Zapis-Log $uloha "Odkaz na Aspire nefunguje a kopii nemáme: $($d.zdroj)" }
            }
        }
        if ($prepnout.Count) {
            UlozTabulku $tab
            $dokl = @(Get-ChildItem (Join-Path $NavodyDir 'web\doklady') -Filter '*.json' | Where-Object {
                $c = [IO.File]::ReadAllText($_.FullName); @($prepnout | Where-Object { $c.Contains($_) }).Count } | ForEach-Object { $_.BaseName })
            if ($dokl.Count) { & (Join-Path $NavodyDir 'navody-doklady.ps1') -Cisla $dokl -Vynutit }
            Zapis-Log $uloha "Odkazy přepnuté na naši kopii: $($prepnout.Count), přepsané doklady: $($dokl.Count)"
        }
    }

    # nové výrobky v tabulce → doklady z posledních 2 dnů znovu (zboží prodané dřív, než ho tabulka znala)
    if ($sDok -gt 0 -and -not $Kar.Count) {
        try { & (Join-Path $NavodyDir 'navody-doklady.ps1') -Od ((Get-Date).AddDays(-2).ToString('yyyy-MM-dd')) }
        catch { Zapis-Log $uloha "Přepočet dokladů: $($_.Exception.Message)" }
    }

    # záloha do OneDrive (jen kopíruje nové a změněné, nic nemaže)
    if (-not $BezZalohy) {
        New-Item -ItemType Directory -Force $zalohaD | Out-Null
        $null = & robocopy $pdfDir (Join-Path $zalohaD 'pdf') /E /XO /R:1 /W:2 /NP /NFL /NDL /NJH /NJS
        foreach ($f in 'aspire-doc.json', 'navody-mapa.json', 'uvex-doc.json') {
            $z = Join-Path $NavodyDir $f; if (Test-Path -LiteralPath $z) { Copy-Item -LiteralPath $z -Destination (Join-Path $zalohaD $f) -Force }
        }
    }
    Zapis-Log $uloha "Zpracováno výrobků: $n (s dokumenty $sDok, v B2B nenalezeno $nenalezeno), staženo PDF: $stazeno"
    "Zpracováno výrobků: $n (s dokumenty $sDok, nenalezeno $nenalezeno), staženo PDF: $stazeno"
} catch {
    Zapis-Log $uloha ("CHYBA: " + $_.Exception.Message)
    throw
} finally {
    $zamek.ReleaseMutex(); $zamek.Dispose()
}
