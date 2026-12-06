# Štítky (cenovky) k příjemce – Brother QL-700, štítek 54 × 17 mm jako sestava v Pohodě.
# Použití (vždy nejdřív cd D:\Pomocnik):
#   .\stitky\stitky-prijemka.ps1 -Prijemka 26SP00920            # jen náhled (PNG do stitky\nahled), nic netiskne
#   .\stitky\stitky-prijemka.ps1 -Prijemka 26SP00920 -Tisk      # vytiskne na Brother QL-700
#   .\stitky\stitky-prijemka.ps1 -Prijemka 26SP00920 -Tisk -JedenNaPolozku   # 1 štítek na položku místo na každý kus
#   .\stitky\stitky-prijemka.ps1 -Prijemka 26SP00920 -Tisk -Tiskarna 'Microsoft Print to PDF'   # zkouška do PDF
param(
  [Parameter(Mandatory)][string[]]$Prijemka,
  [switch]$Tisk,
  [switch]$JedenNaPolozku,
  [string]$Tiskarna = 'Brother QL-700',
  [string]$Nahled = 'D:\Pomocnik\stitky\nahled'
)
. D:\Pomocnik\spolecne.ps1
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
$inv = [Globalization.CultureInfo]::InvariantCulture
$cz = [Globalization.CultureInfo]::GetCultureInfo('cs-CZ')
function N($s) { if ([string]::IsNullOrWhiteSpace($s)) { return 0 }; [double]::Parse(($s.Trim() -replace ',', '.' -replace '\s', ''), $inv) }
function X($s) { [Net.WebUtility]::HtmlDecode($s) }

# --- mServer (jen čtení) ---
$udaj = Nacti-Udaj 'mserver'
$kod = [Text.Encoding]::GetEncoding($MServerKodovaniPrihlaseni)
$auth = [Convert]::ToBase64String($kod.GetBytes(('{0}:{1}' -f $udaj.UserName, $udaj.GetNetworkCredential().Password)))
$hlav = @{ 'STW-Authorization' = "Basic $auth"; 'STW-Application' = 'Pomocnik 4K' }
$cp = [Text.Encoding]::GetEncoding('windows-1250')
function MServer([string]$telo) {
  $x = "<?xml version=`"1.0`" encoding=`"Windows-1250`"?><dat:dataPack id=`"stitky`" ico=`"08576726`" application=`"Pomocnik 4K`" version=`"2.0`" note=`"cteni`" xmlns:dat=`"http://www.stormware.cz/schema/version_2/data.xsd`" xmlns:lst=`"http://www.stormware.cz/schema/version_2/list.xsd`" xmlns:lStk=`"http://www.stormware.cz/schema/version_2/list_stock.xsd`" xmlns:ftr=`"http://www.stormware.cz/schema/version_2/filter.xsd`"><dat:dataPackItem id=`"r`" version=`"2.0`">$telo</dat:dataPackItem></dat:dataPack>"
  $odp = Invoke-WebRequest -Uri ($MServerAdresa.TrimEnd('/') + '/xml') -Method Post -Body $cp.GetBytes($x) -ContentType 'text/xml' -Headers $hlav -UseBasicParsing -TimeoutSec 600
  $cp.GetString($odp.RawContentStream.ToArray())
}

# --- položky příjemky ---
$cisla = ($Prijemka | ForEach-Object { "'" + ($_.Trim() -replace "[^0-9A-Za-z]", '') + "'" }) -join ','
$t = MServer "<lst:listPrijemkaRequest version=`"2.0`" prijemkaVersion=`"2.0`"><lst:requestPrijemka><ftr:queryFilter><ftr:filter>SKPP.Cislo IN ($cisla)</ftr:filter></ftr:queryFilter></lst:requestPrijemka></lst:listPrijemkaRequest>"
$polozky = New-Object System.Collections.Generic.List[object]
foreach ($pm in [regex]::Matches($t, '(?s)<lst:prijemka version="2.0">(.*?)</lst:prijemka>')) {
  $p = $pm.Groups[1].Value
  $cislo = [regex]::Match($p, '<typ:numberRequested[^>]*>([^<]*)').Groups[1].Value
  foreach ($im in [regex]::Matches($p, '(?s)<pri:prijemkaItem>(.*?)</pri:prijemkaItem>')) {
    $i = $im.Groups[1].Value
    $sid = [regex]::Match($i, '(?s)<typ:stockItem>\s*<typ:id>(\d+)</typ:id>').Groups[1].Value
    if (-not $sid) { continue }   # služby, poplatky
    $polozky.Add([pscustomobject]@{ prijemka = $cislo; id = [int]$sid; ks = N ([regex]::Match($i, '<pri:quantity>([^<]*)').Groups[1].Value); text = X ([regex]::Match($i, '<pri:text>([^<]*)').Groups[1].Value) })
  }
}
if ($polozky.Count -eq 0) { throw "Příjemka $($Prijemka -join ', ') nenalezena nebo nemá skladové položky." }

# --- karty: název a prodejní cena s DPH (stejně jako sestava v Pohodě) ---
$ids = ($polozky.id | Sort-Object -Unique) -join ','
$t = MServer "<lStk:listStockRequest version=`"2.0`" stockVersion=`"2.0`"><lStk:requestStock><ftr:queryFilter><ftr:filter>SKz.ID IN ($ids)</ftr:filter></ftr:queryFilter></lStk:requestStock></lStk:listStockRequest>"
$karty = @{}
foreach ($m in [regex]::Matches($t, '(?s)<lStk:stock version="2.0">(.*?)</lStk:stock>')) {
  $s = $m.Groups[1].Value
  $id = [int][regex]::Match($s, '<stk:id>(\d+)</stk:id>').Groups[1].Value
  $cm = [regex]::Match($s, '<stk:sellingPrice payVAT="(\w+)">([^<]*)</stk:sellingPrice>')
  $cena = N $cm.Groups[2].Value
  if ($cm.Groups[1].Value -eq 'false') { $sazba = N ([regex]::Match($s, '<stk:sellingRateVAT value="([^"]*)"').Groups[1].Value); $cena = [math]::Round($cena * (1 + $sazba / 100), 0) }
  $karty[$id] = [pscustomobject]@{ nazev = X ([regex]::Match($s, '<stk:name>([^<]*)</stk:name>').Groups[1].Value); cena = $cena; kod = [regex]::Match($s, '<stk:code>([^<]*)</stk:code>').Groups[1].Value }
}

$stitky = New-Object System.Collections.Generic.List[object]
foreach ($p in $polozky) {
  $k = $karty[$p.id]; if (-not $k) { Write-Warning "Karta $($p.id) ($($p.text)) nenačtena – přeskočeno"; continue }
  $n = if ($JedenNaPolozku) { 1 } else { [int][math]::Max(1, [math]::Ceiling($p.ks)) }
  for ($j = 0; $j -lt $n; $j++) { $stitky.Add([pscustomobject]@{ nazev = $k.nazev; cena = $k.cena; kod = $k.kod; prijemka = $p.prijemka }) }
}

# --- kreslení štítku 54 × 17 mm (jednotky mm) ---
$fNazev = New-Object Drawing.Font('Arial', 7, [Drawing.FontStyle]::Regular, [Drawing.GraphicsUnit]::Point)
$fCena  = New-Object Drawing.Font('Arial', 12, [Drawing.FontStyle]::Bold, [Drawing.GraphicsUnit]::Point)
$sf = New-Object Drawing.StringFormat; $sf.Alignment = 'Center'; $sf.LineAlignment = 'Near'; $sf.FormatFlags = 'LineLimit'; $sf.Trimming = 'EllipsisWord'
$sfc = New-Object Drawing.StringFormat; $sfc.Alignment = 'Center'; $sfc.LineAlignment = 'Far'
function Kresli($g, $s, [single]$w = 54, [single]$h = 17) {
  $g.PageUnit = [Drawing.GraphicsUnit]::Millimeter
  $g.TextRenderingHint = [Drawing.Text.TextRenderingHint]::SingleBitPerPixelGridFit
  $g.DrawString($s.nazev, $fNazev, [Drawing.Brushes]::Black, (New-Object Drawing.RectangleF(1.0, 1.3, ($w - 2.0), 6.4)), $sf)
  $txt = $s.cena.ToString('N2', $cz) + ' Kč'
  $g.DrawString($txt, $fCena, [Drawing.Brushes]::Black, (New-Object Drawing.RectangleF(0, 0, $w, ($h - 0.8))), $sfc)
}

# --- náhled ---
Zajisti-Slozku $Nahled | Out-Null
$i = 0
foreach ($s in ($stitky | Select-Object -Property nazev, cena, kod, prijemka -Unique)) {
  $i++; $bmp = New-Object Drawing.Bitmap(638, 201); $bmp.SetResolution(300, 300)
  $g = [Drawing.Graphics]::FromImage($bmp); $g.Clear([Drawing.Color]::White); Kresli $g $s; $g.Dispose()
  $soubor = Join-Path $Nahled ('{0}_{1:00}_{2}.png' -f $s.prijemka, $i, ($s.kod -replace '[^\w-]', '_'))
  $bmp.Save($soubor, [Drawing.Imaging.ImageFormat]::Png); $bmp.Dispose()
}
"příjemky: $(($polozky.prijemka | Sort-Object -Unique) -join ', ') | položek: $($polozky.Count) | štítků: $($stitky.Count) | náhledy: $Nahled"

# --- tisk ---
if ($Tisk) {
  $doc = New-Object Drawing.Printing.PrintDocument
  $doc.PrinterSettings.PrinterName = $Tiskarna
  if (-not $doc.PrinterSettings.IsValid) { throw "Tiskárna '$Tiskarna' nenalezena." }
  $doc.DocumentName = "Stitky $($Prijemka -join ',')"
  $ps = $doc.PrinterSettings.PaperSizes | Where-Object { $_.PaperName -eq '17mm x 54mm' } | Select-Object -First 1
  if ($ps) { $doc.DefaultPageSettings.PaperSize = $ps; $doc.DefaultPageSettings.Landscape = $true }
  else { $doc.DefaultPageSettings.PaperSize = New-Object Drawing.Printing.PaperSize('Stitek 54x17', 213, 67) }
  $doc.DefaultPageSettings.Margins = New-Object Drawing.Printing.Margins(0, 0, 0, 0)
  $doc.OriginAtMargins = $false
  if ($Tiskarna -match 'PDF') { $doc.PrinterSettings.PrintToFile = $true; $doc.PrinterSettings.PrintFileName = Join-Path $Nahled ("stitky_{0}.pdf" -f ($Prijemka -join '_')) }
  $script:idx = 0
  $doc.add_PrintPage({ param($sender, $e)
    Kresli $e.Graphics $stitky[$script:idx]
    $script:idx++
    $e.HasMorePages = ($script:idx -lt $stitky.Count)
  })
  $doc.Print()
  "vytištěno štítků: $($stitky.Count) na $Tiskarna"
}
