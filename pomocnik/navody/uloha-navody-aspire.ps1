# Založí naplánovanou úlohu \Pomocnik\Navody-Aspire: každý večer ve 22:47 dohledá v B2B Aspire dokumenty
# k novému zboží od Aspire (na webu nebo skladem), obnoví výrobky starší 30 dní, stáhne kopie PDF,
# v neděli ověří odkazy na Aspire a zálohuje vše do OneDrive\Pomocnik\Navody (aspire-dokumenty.ps1).
# Spusťte jednou v účtu User:  cd D:\Pomocnik ; powershell -ExecutionPolicy Bypass -File .\navody\uloha-navody-aspire.ps1
. 'D:\Pomocnik\spolecne.ps1'
$ws = Join-Path $env:SystemRoot 'System32\wscript.exe'
$akce = New-ScheduledTaskAction -Execute $ws -Argument ('"{0}" "{1}"' -f (Join-Path $Koren 'skryte.vbs'), 'D:\Pomocnik\navody\aspire-dokumenty.ps1')
$nast = New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew `
        -ExecutionTimeLimit (New-TimeSpan -Hours 3) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
$t = New-ScheduledTaskTrigger -Daily -At '22:47'
Register-ScheduledTask -TaskName 'Navody-Aspire' -TaskPath '\Pomocnik\' -Action $akce -Trigger $t -Settings $nast -Force | Out-Null
Write-Host 'Úloha \Pomocnik\Navody-Aspire založena (denně ve 22:47).' -ForegroundColor Green
