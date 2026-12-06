# Návody a prohlášení o shodě k dokladům (Otík, 6. 12. 2026)
# Každé 2 minuty: nové a změněné prodejky a vydané faktury z Pohody (mServer, jen čtení) →
# položky porovná s mapou D:\Pomocnik\navody\navody-mapa.json (SQL podmínka na skladovou kartu);
# karty bez skupiny v mapě dostanou dokumenty z B2B Aspire (aspire-doc.json, plní aspire-dokumenty.ps1) →
# pro každý doklad zapíše Navody\doklady\<číslo>.json a nahraje na FTP e-shopu.
# Stránka navody.html?d=<číslo> (odkaz z e-mailu s dokladem z Pohody) JSON zobrazí zákazníkovi.
# V JSON jsou jen názvy výrobků a odkazy – žádné jméno, adresa ani cena.
#   -Od '2026-12-01'  zpracuje doklady změněné od data (jinak od posledního běhu)
#   -Cisla '26PH03301','260102112'  zpracuje jen tyto doklady
#   -Test  nic nezapíše ani nenahraje
#   -Vynutit  nahraje JSON dokladů i bez změny
param([string]$Od = '', [string[]]$Cisla = @(), [switch]$Test, [switch]$Vynutit)
. 'D:\Pomocnik\navody\navody-spolecne.ps1'
$ErrorActionPreference = 'Stop'
$uloha = 'Navody'

if ((Get-Date).Hour -lt $MServerOd) { return }   # mServer běží od 5:00
$stavF   = Join-Path $StavDir 'navody_posledni.txt'
$pdfF    = Join-Path $StavDir 'navody_pdf_nahrane.txt'
$mistni  = Join-Path $NavodyDir 'web\doklady'
New-Item -ItemType Directory -Force $mistni | Out-Null
$ted = Get-Date

try {
    # --- 1) doklady ---
    if ($Cisla.Count) {
        $fp = '<ftr:selectedNumbers>' + (($Cisla | ForEach-Object { "<ftr:number><typ:numberRequested>$(XmlText $_)</typ:numberRequested></ftr:number>" }) -join '') + '</ftr:selectedNumbers>'
        $fi = $fp
    } else {
        if ($Od) { $odkdy = [datetime]::Parse($Od) }
        elseif (Test-Path -LiteralPath $stavF) { $odkdy = [datetime]::Parse((Get-Content -LiteralPath $stavF -Raw).Trim()).AddMinutes(-3) }
        else { $odkdy = $ted.AddDays(-1) }
        $fp = '<ftr:lastChanges>' + $odkdy.ToString('yyyy-MM-ddTHH:mm:ss') + '</ftr:lastChanges>'
        $fi = $fp
    }
    $doc = MServer @(
        "<lst:listProdejkaRequest version=`"2.0`" prodejkaVersion=`"2.0`"><lst:requestProdejka><ftr:filter>$fp</ftr:filter></lst:requestProdejka></lst:listProdejkaRequest>",
        "<lst:listInvoiceRequest version=`"2.0`" invoiceType=`"issuedInvoice`" invoiceVersion=`"2.0`"><lst:requestInvoice><ftr:filter>$fi</ftr:filter></lst:requestInvoice></lst:listInvoiceRequest>"
    ) 'navody-doklady'
    $ns = NsMgr $doc
    foreach ($r in $doc.SelectNodes('//rsp:responsePackItem', $ns)) { if ($r.state -ne 'ok' -and $r.note -notmatch 'nenalezen|Nebyl') { throw "mServer: $($r.state) $($r.note)" } }

    $doklady = @()
    foreach ($p in $doc.SelectNodes('//lst:prodejka', $ns)) {
        $cislo = $p.SelectSingleNode('pro:prodejkaHeader/pro:number/typ:numberRequested', $ns).InnerText
        $pol = foreach ($i in $p.SelectNodes('pro:prodejkaDetail/pro:prodejkaItem', $ns)) {
            $sid = $i.SelectSingleNode('pro:stockItem/typ:stockItem/typ:id', $ns)
            if ($sid) { [pscustomobject]@{ id = $sid.InnerText; text = $i.SelectSingleNode('pro:text', $ns).InnerText } } }
        $doklady += [pscustomobject]@{ cislo = $cislo; polozky = @($pol) }
    }
    foreach ($f in $doc.SelectNodes('//lst:invoice', $ns)) {
        $cislo = $f.SelectSingleNode('inv:invoiceHeader/inv:number/typ:numberRequested', $ns).InnerText
        $pol = foreach ($i in $f.SelectNodes('inv:invoiceDetail/inv:invoiceItem', $ns)) {
            $sid = $i.SelectSingleNode('inv:stockItem/typ:stockItem/typ:id', $ns)
            if ($sid) { [pscustomobject]@{ id = $sid.InnerText; text = $i.SelectSingleNode('inv:text', $ns).InnerText } } }
        $doklady += [pscustomobject]@{ cislo = $cislo; polozky = @($pol) }
    }
    if (-not $doklady.Count) { if (-not $Cisla.Count) { Set-Content -LiteralPath $stavF $ted.ToString('s') }; return }

    # --- 2) které karty patří do které skupiny mapy ---
    $mapa = Get-Content -LiteralPath (Join-Path $NavodyDir 'navody-mapa.json') -Raw -Encoding UTF8 | ConvertFrom-Json
    $idcka = @($doklady | ForEach-Object { $_.polozky } | ForEach-Object { $_.id } | Where-Object { $_ } | Sort-Object -Unique)
    $skupinaKarty = @{}; $eanKarty = @{}; $kodKarty = @{}; $eanVse = @{}
    if ($idcka.Count -and $mapa.Count) {
        $in = 'SKz.ID IN (' + ($idcka -join ',') + ')'
        $dotazy = @(foreach ($g in $mapa) { "<lStk:listStockRequest version=`"2.0`" stockVersion=`"2.0`"><lStk:requestStock><ftr:queryFilter><ftr:filter>$(XmlText "$in AND ($($g.podminka))")</ftr:filter></ftr:queryFilter></lStk:requestStock></lStk:listStockRequest>" })
        # poslední dotaz: kód a EAN všech karet z dokladů (pro dokumenty Aspire u karet bez skupiny v mapě)
        $dotazy += "<lStk:listStockRequest version=`"2.0`" stockVersion=`"2.0`"><lStk:requestStock><ftr:queryFilter><ftr:filter>$(XmlText $in)</ftr:filter></ftr:queryFilter></lStk:requestStock></lStk:listStockRequest>"
        $d2 = MServer $dotazy 'navody-karty'
        $n2 = NsMgr $d2
        $vys = @($d2.SelectNodes('//rsp:responsePackItem', $n2))
        for ($k = 0; $k -lt $mapa.Count; $k++) {
            foreach ($sh in $vys[$k].SelectNodes('.//stk:stockHeader', $n2)) {
                $idt = $sh.SelectSingleNode('stk:id', $n2).InnerText
                if (-not $skupinaKarty.ContainsKey($idt)) {
                    $skupinaKarty[$idt] = $mapa[$k]
                    $e = $sh.SelectSingleNode('stk:EAN', $n2); if ($e -and $e.InnerText.Trim()) { $eanKarty[$idt] = $e.InnerText.Trim() }
                }
            }
        }
        if ($vys.Count -gt $mapa.Count) {
            foreach ($sh in $vys[$mapa.Count].SelectNodes('.//stk:stockHeader', $n2)) {
                $idt = $sh.SelectSingleNode('stk:id', $n2).InnerText
                $c = $sh.SelectSingleNode('stk:code', $n2); if ($c) { $kodKarty[$idt] = $c.InnerText.Trim() }
                $e = $sh.SelectSingleNode('stk:EAN', $n2); if ($e -and $e.InnerText.Trim()) { $eanVse[$idt] = $e.InnerText.Trim() }
            }
        }
    }

    # --- 3) JSON pro každý doklad ---
    function Url($o) { if ($o.url) { return $o.url }; return "$NavodyWeb/pdf/" + ((($o.soubor -split '/') | ForEach-Object { [Uri]::EscapeDataString($_) }) -join '/') }
    # Skupina s "podleEan" (např. Uvex): prohlášení o shodě podle EAN karty z tabulky EAN → zdroj (PDF výrobce);
    # PDF se stáhne k nám až při prvním prodeji (soubor podle vzoru "eanSoubor", {EAN} = EAN karty).
    $nahrat = @(); $pdfPotreba = @{}; $zdroje = @{}; $eanTab = @{}; $asp = $null
    foreach ($dk in $doklady) {
        $bezp = ($dk.cislo -replace '[^0-9A-Za-z]', '')
        if (-not $bezp) { continue }
        $vystup = @(); $videno = @{}
        foreach ($p in $dk.polozky) {
            $g = $skupinaKarty[$p.id]
            if (-not $g) {
                # karta bez skupiny v mapě: dokumenty z B2B Aspire (tabulka aspire-doc.json, plní aspire-dokumenty.ps1)
                if ($null -eq $asp) {
                    $af = Join-Path $NavodyDir 'aspire-doc.json'
                    $asp = if (Test-Path -LiteralPath $af) { Get-Content -LiteralPath $af -Raw -Encoding UTF8 | ConvertFrom-Json } else { $false }
                }
                if (-not $asp) { continue }
                $kar = $null; $kk = [string]$kodKarty[$p.id]
                if ($kk -match '^(\d{8})(-|$)' -and $asp.produkty.($Matches[1])) { $kar = $Matches[1] }
                elseif ($eanVse[$p.id] -and $asp.ean.($eanVse[$p.id])) { $kar = [string]$asp.ean.($eanVse[$p.id]) }
                if (-not $kar) { continue }
                $klic = 'Aspire|' + $kar
                if ($videno.ContainsKey($klic)) { continue }
                $videno[$klic] = 1
                $odk = @(foreach ($o in @($asp.produkty.$kar.odk)) {
                    $dd = $asp.dokumenty.($o.dok)
                    if (-not $dd) { continue }
                    if ($dd.odkaz -eq 'aspire') { [ordered]@{ popis = $o.popis; url = $dd.zdroj } }
                    else { $pdfPotreba[$dd.soubor] = 1; $zdroje[$dd.soubor] = $dd.zdroj; [ordered]@{ popis = $o.popis; url = (Url ([pscustomobject]@{ soubor = $dd.soubor })) } }
                })
                if (-not $odk.Count) { continue }
                $vystup += [ordered]@{ nazev = ($p.text -replace '\s+', ' ').Trim(); odkazy = $odk }
                continue
            }
            $klic = if ($g.podleEan) { $g.nazev + '|' + $eanKarty[$p.id] } else { $g.nazev }
            if ($videno.ContainsKey($klic)) { continue }
            $videno[$klic] = 1
            $odk = @($g.odkazy | ForEach-Object { if ($_.soubor) { $pdfPotreba[$_.soubor] = 1 }; [ordered]@{ popis = $_.popis; url = (Url $_) } })
            if ($g.podleEan) {
                if (-not $eanTab.ContainsKey($g.podleEan)) {
                    $tf = Join-Path $NavodyDir $g.podleEan
                    $eanTab[$g.podleEan] = if (Test-Path -LiteralPath $tf) { Get-Content -LiteralPath $tf -Raw -Encoding UTF8 | ConvertFrom-Json } else { $null }
                }
                $t = $eanTab[$g.podleEan]; $ean = $eanKarty[$p.id]
                if ($t -and $ean -and $t.$ean) {
                    $sb = $g.eanSoubor -replace '\{EAN\}', $ean
                    $pdfPotreba[$sb] = 1; $zdroje[$sb] = $t.$ean.zdroj
                    $odk += [ordered]@{ popis = 'Prohlášení o shodě'; url = (Url ([pscustomobject]@{ soubor = $sb })) }
                }
            }
            if (-not $odk.Count) { continue }
            $vystup += [ordered]@{ nazev = ($p.text -replace '\s+', ' ').Trim(); odkazy = $odk }
        }
        $json = ([ordered]@{ doklad = $bezp; polozky = $vystup } | ConvertTo-Json -Depth 6 -Compress)
        $soub = Join-Path $mistni "$bezp.json"
        $stary = if (Test-Path -LiteralPath $soub) { [IO.File]::ReadAllText($soub) } else { '' }
        if ($stary -ne $json -or $Vynutit) {
            if (-not $Test) { [IO.File]::WriteAllText($soub, $json, (New-Object Text.UTF8Encoding($false))) }
            $nahrat += @{ Mistni = $soub; Vzdalena = "$NavodyFtp/doklady/$bezp.json" }
        }
    }

    # --- 4) PDF, která na FTP ještě nejsou ---
    $uz = @{}; if (Test-Path -LiteralPath $pdfF) { Get-Content -LiteralPath $pdfF -Encoding UTF8 | ForEach-Object { $uz[$_] = 1 } }
    $novaPdf = @($pdfPotreba.Keys | Where-Object { -not $uz.ContainsKey($_) })
    $nahranaPdf = @()
    foreach ($s in $novaPdf) {
        $m = Join-Path (Join-Path $NavodyDir 'pdf') ($s -replace '/', '\')
        if (-not (Test-Path -LiteralPath $m) -and $zdroje[$s] -and -not $Test) {
            try {
                [Net.ServicePointManager]::SecurityProtocol = 'Tls12'
                New-Item -ItemType Directory -Force (Split-Path $m) | Out-Null
                Invoke-WebRequest $zdroje[$s] -OutFile $m -UseBasicParsing -TimeoutSec 60
                $b = [IO.File]::ReadAllBytes($m); if ([Text.Encoding]::ASCII.GetString($b, 0, 4) -ne '%PDF') { Remove-Item -LiteralPath $m; throw 'nejde o PDF' }
            } catch { Zapis-Log $uloha "Nestáhl jsem $($zdroje[$s]): $($_.Exception.Message)" }
        }
        if (Test-Path -LiteralPath $m) { $nahrat = @(@{ Mistni = $m; Vzdalena = "$NavodyFtp/pdf/$s" }) + $nahrat; $nahranaPdf += $s } else { Zapis-Log $uloha "Chybí PDF $m" }
    }

    if ($Test) { "Doklady: $($doklady.Count), k nahrání: $($nahrat.Count)"; $nahrat | ForEach-Object { '  ' + $_.Vzdalena }; return }
    if ($nahrat.Count) {
        FtpNahraj $nahrat
        if ($nahranaPdf.Count) { Add-Content -LiteralPath $pdfF -Value $nahranaPdf -Encoding UTF8 }
        Zapis-Log $uloha ("Doklady: " + $doklady.Count + ", nahráno: " + $nahrat.Count)
    }
    if (-not $Cisla.Count) { Set-Content -LiteralPath $stavF $ted.ToString('s') }
} catch {
    Zapis-Log $uloha ("CHYBA: " + $_.Exception.Message)
    throw
}
