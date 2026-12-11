# Posle zbozi z feedu dodavatelu (denni snimky Hlidace D:\Pomocnik\hlidac\snimky\feed_*.csv) do 4K Admin pro chatbota:
# „u dodavatele je, dorazi za X dni“. Spousti se na konci hlidac.ps1 (po hlidac-client.ps1). Rucne:
#   cd D:\Pomocnik\hlidac
#   powershell -ExecutionPolicy Bypass -File .\dodavatele-client.ps1
# Sloupce snimku se hledaji podle nazvu (kod, ean, nazev, vyrobce, sklad, dny). Pri nasazeni overit vypisem -Test.
param(
    [string]$Portal = 'https://client.4kluciodkol.cz',
    [string]$Slozka = 'D:\Pomocnik\hlidac\snimky',
    [switch]$Test
)
. D:\Pomocnik\spolecne.ps1
$ErrorActionPreference = 'Stop'

# mozne nazvy sloupcu (mala pismena, bez diakritiky)
$Sloupce = @{
    kod     = @('kod', 'code', 'productno', 'sku', 'katalogove_cislo', 'id')
    ean     = @('ean', 'ean13', 'barcode', 'carovy_kod')
    nazev   = @('nazev', 'name', 'productname', 'product', 'title', 'popis_kratky')
    vyrobce = @('vyrobce', 'manufacturer', 'brand', 'znacka')
    sklad   = @('sklad', 'stav_zasob', 'stock', 'qty', 'quantity', 'skladem', 'mnozstvi', 'stock_quantity')
    dny     = @('dny', 'dostupnost_dny', 'delivery_days', 'dodani_dny', 'availability_days')
}
function Bez([string]$s) { ($s.Normalize([Text.NormalizationForm]::FormD) -replace '\p{Mn}', '').ToLower().Trim() }
function Najdi($hlavicka, $klic) {
    foreach ($kand in $Sloupce[$klic]) { foreach ($h in $hlavicka) { if ((Bez $h) -eq $kand) { return $h } } }
    return $null
}
function Cislo($v) {
    if ($null -eq $v) { return $null }
    $t = ([string]$v) -replace '[^\d,.-]', '' -replace ',', '.'
    if ($t -eq '') { return $null }
    $n = 0.0
    if ([double]::TryParse($t, [Globalization.NumberStyles]::Float, [Globalization.CultureInfo]::InvariantCulture, [ref]$n)) { return [int][math]::Floor($n) }
    return $null
}

$polozky = New-Object System.Collections.Generic.List[object]
foreach ($f in Get-ChildItem -LiteralPath $Slozka -Filter 'feed_*.csv') {
    $zdroj = $f.BaseName -replace '^feed_', ''
    $prvni = (Get-Content -LiteralPath $f.FullName -TotalCount 1 -Encoding UTF8)
    $odd = if (($prvni -split ';').Count -gt ($prvni -split ',').Count) { ';' } else { ',' }
    $radky = Import-Csv -LiteralPath $f.FullName -Delimiter $odd -Encoding UTF8
    if (-not $radky) { continue }
    $hl = $radky[0].PSObject.Properties.Name
    $m = @{}; foreach ($k in $Sloupce.Keys) { $m[$k] = Najdi $hl $k }
    if ($Test) { "$zdroj ($($radky.Count) radku, oddelovac '$odd'): " + (($Sloupce.Keys | ForEach-Object { "$_=" + $m[$_] }) -join ', '); "  hlavicka: " + ($hl -join ' | ') }
    if (-not $m.nazev) { Write-Warning "$zdroj – nenasel jsem sloupec s nazvem, preskakuji"; continue }
    foreach ($r in $radky) {
        $n = [string]$r.($m.nazev)
        if ([string]::IsNullOrWhiteSpace($n)) { continue }
        $polozky.Add([ordered]@{
            zdroj   = $zdroj
            kod     = if ($m.kod) { [string]$r.($m.kod) } else { '' }
            ean     = if ($m.ean) { [string]$r.($m.ean) } else { '' }
            nazev   = $n.Trim()
            vyrobce = if ($m.vyrobce) { [string]$r.($m.vyrobce) } else { '' }
            sklad   = if ($m.sklad) { $s = Cislo $r.($m.sklad); if ($null -eq $s) { 0 } else { $s } } else { 0 }
            dny     = if ($m.dny) { Cislo $r.($m.dny) } else { $null }
        })
    }
}
"Polozek celkem: $($polozky.Count)"
if ($Test) { $polozky | Select-Object -First 5 | ForEach-Object { $_ | ConvertTo-Json -Compress }; return }

$token = (Nacti-Udaj 'client_klice').GetNetworkCredential().Password
$json = @{ items = $polozky } | ConvertTo-Json -Depth 4 -Compress
$body = [Text.Encoding]::UTF8.GetBytes($json)
$odp = Invoke-RestMethod -Uri ($Portal.TrimEnd('/') + '/api/sync/dodavatele') -Method Post -Body $body `
       -ContentType 'application/json; charset=utf-8' -Headers @{ Authorization = "Bearer $token" } -TimeoutSec 300
if (-not $odp.ok) { throw ('Client odmitl data: ' + ($odp | ConvertTo-Json -Compress)) }
"4K Admin chatbot: zbozi u dodavatelu $($odp.polozek)"
