# Posle data hlidace (D:\Pomocnik\hlidac\data.json) do 4K Admin – modul Hlidac na client.4kluciodkol.cz.
# Spousti ho hlidac.ps1 na konci kazdeho ranniho behu. Rucne:
#   cd D:\Pomocnik\hlidac
#   powershell -ExecutionPolicy Bypass -File .\hlidac-client.ps1
param([string]$Portal = 'https://client.4kluciodkol.cz', [string]$Soubor = 'D:\Pomocnik\hlidac\data.json')
. D:\Pomocnik\spolecne.ps1
$ErrorActionPreference = 'Stop'
$token = (Nacti-Udaj 'client_klice').GetNetworkCredential().Password
$body = [IO.File]::ReadAllBytes($Soubor)
$odp = Invoke-RestMethod -Uri ($Portal.TrimEnd('/') + '/api/sync/hlidac') -Method Post -Body $body `
       -ContentType 'application/json; charset=utf-8' -Headers @{ Authorization = "Bearer $token" } -TimeoutSec 120
if (-not $odp.ok) { throw ('Client odmitl data: ' + ($odp | ConvertTo-Json -Compress)) }
"4K Admin: novinek $($odp.novinky), zmen cen $($odp.zmeny)"
