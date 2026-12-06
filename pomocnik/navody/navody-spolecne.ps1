# Společné funkce pro návody a prohlášení o shodě (Otík, 6. 12. 2026)
# - MServer: pošle XML s několika dataPackItem a vrátí odpověď (windows-1250)
# - FtpNahraj: nahraje soubory na FTP e-shopu (BSSHOP, ftpes) přes WinSCP, přepisuje
# Veřejná adresa FTP složky /Obrázky/Eshop/... = https://cdn.4kluciodkol.cz/data/user-content/Obr%C3%A1zky/Eshop/...
. 'D:\Pomocnik\spolecne.ps1'

$NavodyDir   = 'D:\Pomocnik\navody'
$NavodyFtp   = '/Obrázky/Eshop/Navody'
$NavodyWeb   = 'https://cdn.4kluciodkol.cz/data/user-content/Obr%C3%A1zky/Eshop/Navody'
$cp1250      = [Text.Encoding]::GetEncoding('windows-1250')

function MServer([string[]]$polozky, [string]$id = 'navody', [int]$timeout = 300) {
    $udaj = Nacti-Udaj 'mserver'
    $kod  = [Text.Encoding]::GetEncoding($MServerKodovaniPrihlaseni)
    $auth = [Convert]::ToBase64String($kod.GetBytes(('{0}:{1}' -f $udaj.UserName, $udaj.GetNetworkCredential().Password)))
    $hlav = @{ 'STW-Authorization' = "Basic $auth"; 'STW-Application' = 'Pomocnik 4K' }
    $i = 0
    $telo = ($polozky | ForEach-Object { $i++; "<dat:dataPackItem id=`"p$i`" version=`"2.0`">$_</dat:dataPackItem>" }) -join ''
    $x = "<?xml version=`"1.0`" encoding=`"Windows-1250`"?><dat:dataPack id=`"$id`" ico=`"08576726`" application=`"Pomocnik 4K`" version=`"2.0`" note=`"$id`"" +
         ' xmlns:dat="http://www.stormware.cz/schema/version_2/data.xsd" xmlns:lst="http://www.stormware.cz/schema/version_2/list.xsd"' +
         ' xmlns:lStk="http://www.stormware.cz/schema/version_2/list_stock.xsd" xmlns:stk="http://www.stormware.cz/schema/version_2/stock.xsd"' +
         ' xmlns:ftr="http://www.stormware.cz/schema/version_2/filter.xsd" xmlns:typ="http://www.stormware.cz/schema/version_2/type.xsd">' + $telo + '</dat:dataPack>'
    $odp = Invoke-WebRequest -Uri ($MServerAdresa.TrimEnd('/') + '/xml') -Method Post -Body $cp1250.GetBytes($x) -ContentType 'text/xml' -Headers $hlav -UseBasicParsing -TimeoutSec $timeout
    [xml]$doc = $cp1250.GetString($odp.RawContentStream.ToArray())
    return ,$doc
}

function NsMgr([xml]$doc) {
    $ns = New-Object Xml.XmlNamespaceManager $doc.NameTable
    $ns.AddNamespace('rsp', 'http://www.stormware.cz/schema/version_2/response.xsd')
    $ns.AddNamespace('rdc', 'http://www.stormware.cz/schema/version_2/documentresponse.xsd')
    $ns.AddNamespace('lst', 'http://www.stormware.cz/schema/version_2/list.xsd')
    $ns.AddNamespace('lStk', 'http://www.stormware.cz/schema/version_2/list_stock.xsd')
    $ns.AddNamespace('stk', 'http://www.stormware.cz/schema/version_2/stock.xsd')
    $ns.AddNamespace('pro', 'http://www.stormware.cz/schema/version_2/prodejka.xsd')
    $ns.AddNamespace('inv', 'http://www.stormware.cz/schema/version_2/invoice.xsd')
    $ns.AddNamespace('typ', 'http://www.stormware.cz/schema/version_2/type.xsd')
    return ,$ns
}

function XmlText([string]$s) { [Security.SecurityElement]::Escape($s) }

# $soubory: pole @{ Mistni = 'D:\...'; Vzdalena = '/Obrázky/Eshop/Navody/...' }
function FtpNahraj($soubory) {
    if (-not $soubory -or -not @($soubory).Count) { return }
    $WinScp = @('D:\Pomocnik\winscp\WinSCP.com', "${env:ProgramFiles(x86)}\WinSCP\WinSCP.com", "$env:ProgramFiles\WinSCP\WinSCP.com",
                "$env:LOCALAPPDATA\Programs\WinSCP\WinSCP.com") | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1
    if (-not $WinScp) { throw 'Chybí WinSCP.' }
    $hex = ((Get-Content -LiteralPath (Join-Path $StavDir 'ftp_eshop_otisk.txt') -Raw) -replace '[^0-9A-Fa-f]', '').ToLower()
    $otisk = (($hex -split '(..)' | Where-Object { $_ }) -join ':')
    $ftp = Nacti-Udaj 'ftp_eshop'
    function Q([string]$s) { '"' + $s.Replace('"', '""') + '"' }
    $open = 'open ftpes://' + [Uri]::EscapeDataString($ftp.UserName) + '@ftp.bsshop.cz/ -password=' + (Q $ftp.GetNetworkCredential().Password) +
            ' -certificate=' + (Q $otisk) + ' -passive=on -timeout=60'
    $prikazy = @('option batch continue', 'option confirm off', $open)
    $slozky = @($soubory | ForEach-Object { $_.Vzdalena.Substring(0, $_.Vzdalena.LastIndexOf('/')) } | Sort-Object -Unique)
    foreach ($s in $slozky) {   # vytvořit i nadřazené složky (chyba "už existuje" se ignoruje)
        $cast = ''
        foreach ($k in ($s.Trim('/') -split '/')) { $cast += '/' + $k; $prikazy += 'mkdir ' + (Q $cast) }
    }
    $prikazy += 'option batch abort'
    foreach ($f in $soubory) { $prikazy += 'put -nopermissions -nopreservetime ' + (Q $f.Mistni) + ' ' + (Q $f.Vzdalena) }
    $prikazy += 'exit'
    $tmp = Join-Path $env:TEMP ('winscp-' + [guid]::NewGuid().ToString('N') + '.txt')
    try {
        [IO.File]::WriteAllLines($tmp, [string[]]$prikazy, (New-Object Text.UTF8Encoding($true)))
        $out = & $WinScp /ini=nul /nologo "/script=$tmp" 2>&1
        if ($LASTEXITCODE -ne 0) { throw ('WinSCP chyba: ' + (($out | Select-Object -Last 4) -join ' | ')) }
    } finally { Remove-Item -LiteralPath $tmp -ErrorAction SilentlyContinue }
}
