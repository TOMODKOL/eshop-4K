# Posle zbozi z feedu dodavatelu (OneDrive Pomocnik\Ceníky, stahuje uloha Feedy v 5:47) do 4K Admin pro chatbota:
# „u dodavatele je X ks, dorazi za Y dni“. Ceny se neposilaji. Spousti se denne v 6:25 po Feedech (uloha \Pomocnik\Dodavatele-chatbot, log logy\dodavatele_chatbot_RRRR-MM.log). Rucne:
#   cd D:\Pomocnik
#   powershell -ExecutionPolicy Bypass -File .\dodavatele-client.ps1          (odesle)
#   powershell -ExecutionPolicy Bypass -File .\dodavatele-client.ps1 -Test    (jen vypise pocty a ukazky)
param(
    [string]$Portal = 'https://client.4kluciodkol.cz',
    [string]$Ceniky = '',
    [switch]$Test
)
. D:\Pomocnik\spolecne.ps1
$ErrorActionPreference = 'Stop'
if (-not $Ceniky) {
    $od = 'D:\User\OneDrive - 4 KLUCI OD KOL s.r.o\Pomocnik'
    $Ceniky = (Get-ChildItem -LiteralPath $od -Directory | Where-Object { $_.Name -match '^Cen.ky$' } | Select-Object -First 1).FullName
}
if (-not $Ceniky -or -not (Test-Path -LiteralPath $Ceniky)) { throw "Nenalezena slozka Ceniky ($Ceniky)" }

$polozky = New-Object System.Collections.Generic.List[object]
$pocty = [ordered]@{}

function Cislo($v) {
    if ($null -eq $v) { return $null }
    $t = ([string]$v) -replace '[^\d,.-]', '' -replace ',', '.'
    if ($t -eq '' -or $t -eq '-' -or $t -eq '.') { return $null }
    $n = 0.0
    if ([double]::TryParse($t, [Globalization.NumberStyles]::Float, [Globalization.CultureInfo]::InvariantCulture, [ref]$n)) { return [int][math]::Floor($n) }
    return $null
}
function Prvni($d, [string[]]$klice) { foreach ($k in $klice) { if ($d.ContainsKey($k) -and "$($d[$k])".Trim() -ne '') { return "$($d[$k])".Trim() } }; return '' }
function Pridej($zdroj, $kod, $ean, $nazev, $vyrobce, $sklad, $dny) {
    if ([string]::IsNullOrWhiteSpace($nazev)) { return }
    $polozky.Add([ordered]@{ zdroj = $zdroj; kod = $kod; ean = $ean; nazev = $nazev.Trim(); vyrobce = $vyrobce; sklad = $(if ($null -eq $sklad) { 0 } else { $sklad }); dny = $dny })
    $pocty[$zdroj] = 1 + [int]$pocty[$zdroj]
}
function Ctenar([string]$f) {
    $s = [IO.File]::OpenRead($f)
    if ($f -like '*.gz') { $s = New-Object IO.Compression.GZipStream($s, [IO.Compression.CompressionMode]::Decompress) }
    $nas = New-Object Xml.XmlReaderSettings; $nas.IgnoreComments = $true; $nas.DtdProcessing = 'Ignore'
    return [Xml.XmlReader]::Create($s, $nas)
}

# Obecny feed: kazda polozka je prvek $Prvek, udaje v primych potomcich.
function Feed([string]$zdroj, [string]$soubor, [string]$prvek) {
    $f = Join-Path $Ceniky $soubor
    if (-not (Test-Path -LiteralPath $f)) { Write-Warning "$zdroj – chybi $soubor"; return }
    $r = Ctenar $f
    try {
        while ($r.ReadToFollowing($prvek)) {
            $d = @{}
            $x = New-Object Xml.XmlDocument
            $x.Load($r.ReadSubtree())
            foreach ($c in $x.DocumentElement.ChildNodes) {
                if ($c.NodeType -ne 'Element' -or $d.ContainsKey($c.LocalName)) { continue }
                if ($c.SelectSingleNode('*')) { continue }   # vnořené (parametry, obrázky) přeskočit
                $d[$c.LocalName] = $c.InnerText
            }
            $nazev = Prvni $d @('PRODUCTNAME', 'PRODUCT_NAME', 'nazev', 'PRODUCT')
            $var = Prvni $d @('VARIANT')
            if ($var -and $nazev -notlike "*$var*") { $nazev = "$nazev $var" }
            $sklad = Cislo (Prvni $d @('STOCK_QUANTITY', 'STOCK_ITEM', 'IN_STOCK', 'STOCK', 'STORE', 'stav_zasob', 'QUANTITY'))
            $dny = Cislo (Prvni $d @('dostupnost_dny', 'DELIVERY_DATE'))
            Pridej $zdroj (Prvni $d @('CODE', 'kod', 'PRODUCTCODE', 'PRODUCTNO', 'ITEM_ID', 'ID')) (Prvni $d @('EAN', 'ean')) $nazev (Prvni $d @('MANUFACTURER', 'vyrobce', 'BRAND')) $sklad $dny
        }
    } finally { $r.Close() }
}

# Aspire (SOAP katalog Benefit): polozka = KatalogPolozka, sklad po velikostech v Sortiment/SortimentPolozka (Mnozstvi, OznX1).
function Aspire {
    $f = Join-Path $Ceniky 'Aspire\Aspire_katalog.xml'
    if (-not (Test-Path -LiteralPath $f)) { Write-Warning 'Aspire – chybi katalog'; return }
    $r = Ctenar $f
    try {
        while ($r.ReadToFollowing('KatalogPolozka')) {
            $x = New-Object Xml.XmlDocument
            $x.Load($r.ReadSubtree())
            $p = $x.DocumentElement
            $nazev = "$($p['Nazev'].InnerText)"; $znacka = "$($p.SelectSingleNode('*[local-name()=''Znacka'']/*[local-name()=''Nazev'']').InnerText)"
            $kar = "$($p.SelectSingleNode('*[local-name()=''Id'']/*[local-name()=''KarCislo'']').InnerText)"
            $sorts = $p.SelectNodes('*[local-name()=''Sortiment'']/*[local-name()=''SortimentPolozka'']')
            foreach ($s in $sorts) {
                $vel = "$($s['OznX1'].InnerText)".Trim()
                $n = if ($vel -and $vel -ne 'Uni' -and $sorts.Count -gt 1) { "$nazev vel. $vel" } else { $nazev }
                Pridej 'Aspire' $kar '' $n $(if ($znacka -eq 'SERVIS') { '' } else { $znacka }) (Cislo $s['Mnozstvi'].InnerText) $null
            }
        }
    } finally { $r.Close() }
}

Aspire
Feed 'BikeBrothers' 'BikeBrothers\BikeBrothers_feed.xml' 'SHOPITEM'
Feed 'Progress' 'Progress\Progress_feed.xml' 'SHOPITEM'
Feed 'Schindler' 'Schindler\Schindler_feed.xml.gz' 'SHOPITEM'
Feed 'Cyklomax' 'Cyklomax\Cyklomax_feed.xml' 'PRODUCT'
Feed 'Cyklospeciality' 'Cyklospeciality\Cyklospeciality_feed.xml' 'SHOPITEM'
Feed 'Rascal' 'Rascal\Rascal_feed.xml' 'SHOPITEM'
Feed 'Levelsport' 'Levelsport\POC_ceny.xml' 'item'
Feed 'Levelsport' 'Levelsport\LEZYNE_ceny.xml' 'item'

$souhrn = "Polozek celkem: $($polozky.Count) (" + (($pocty.Keys | ForEach-Object { "$_ $($pocty[$_])" }) -join ', ') + ")"
$souhrn
if ($Test) {
    foreach ($z in $pocty.Keys) { $polozky | Where-Object { $_.zdroj -eq $z } | Select-Object -First 2 | ForEach-Object { $_ | ConvertTo-Json -Compress } }
    return
}

$token = (Nacti-Udaj 'client_klice').GetNetworkCredential().Password
$json = @{ items = $polozky } | ConvertTo-Json -Depth 4 -Compress
$body = [Text.Encoding]::UTF8.GetBytes($json)
$odp = Invoke-RestMethod -Uri ($Portal.TrimEnd('/') + '/api/sync/dodavatele') -Method Post -Body $body `
       -ContentType 'application/json; charset=utf-8' -Headers @{ Authorization = "Bearer $token" } -TimeoutSec 600
if (-not $odp.ok) { throw ('Client odmitl data: ' + ($odp | ConvertTo-Json -Compress)) }
"4K Admin chatbot: zbozi u dodavatelu $($odp.polozek)"
Zapis-Log 'dodavatele_chatbot' ($souhrn + " → 4K Admin: $($odp.polozek)")
