#Requires -Version 5.1
<#
.SYNOPSIS
  Enregistre les tâches Windows de sauvegarde KrosmozJDR (WSL).

.DESCRIPTION
  - 11h30 et 22h30 : backup BDD seule (scripts/backup-scheduled.sh)
  - Dimanche 22h30 : backup complet (storage + private/game) via --full
  Option « exécuter dès que possible si l’heure est manquée » (StartWhenAvailable).

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File \\wsl$\krosmozdebian\var\www\KrosmozJdr\scripts\register-backup-tasks.ps1
#>

$ErrorActionPreference = 'Stop'

$WslDistro = 'krosmozdebian'
$WslUser = 'goodwater'
$ScriptPath = '/var/www/KrosmozJdr/scripts/backup-scheduled.sh'

function New-KrosmozBackupTask {
    param(
        [Parameter(Mandatory)][string]$TaskName,
        [Parameter(Mandatory)][string]$Arguments,
        [Parameter(Mandatory)]$Trigger
    )

    $action = New-ScheduledTaskAction -Execute 'wsl.exe' -Argument $Arguments
    $settings = New-ScheduledTaskSettingsSet `
        -StartWhenAvailable `
        -AllowStartIfOnBatteries `
        -DontStopIfGoingOnBatteries `
        -MultipleInstances IgnoreNew `
        -ExecutionTimeLimit (New-TimeSpan -Hours 3)

    $principal = New-ScheduledTaskPrincipal -UserId $env:USERNAME -LogonType Interactive -RunLevel Limited

    Register-ScheduledTask `
        -TaskName $TaskName `
        -Action $action `
        -Trigger $Trigger `
        -Settings $settings `
        -Principal $principal `
        -Force | Out-Null

    Write-Host "OK $TaskName"
}

$dailyArgs = "-d $WslDistro -u $WslUser -- bash $ScriptPath"
$fullArgs = "-d $WslDistro -u $WslUser -- bash $ScriptPath --full"

# Quotidien 11h30
$t1130 = New-ScheduledTaskTrigger -Daily -At '11:30'
New-KrosmozBackupTask -TaskName 'KrosmozJDR-Backup-1130' -Arguments $dailyArgs -Trigger $t1130

# Quotidien 22h30
$t2230 = New-ScheduledTaskTrigger -Daily -At '22:30'
New-KrosmozBackupTask -TaskName 'KrosmozJDR-Backup-2230' -Arguments $dailyArgs -Trigger $t2230

# Hebdo dimanche 22h30 (complet) — en plus du quotidien du même créneau
$tSun = New-ScheduledTaskTrigger -Weekly -DaysOfWeek Sunday -At '22:35'
New-KrosmozBackupTask -TaskName 'KrosmozJDR-Backup-Weekly-Full' -Arguments $fullArgs -Trigger $tSun

Write-Host ''
Write-Host 'Tâches enregistrées. Vérifier : Get-ScheduledTask -TaskName "KrosmozJDR-Backup*"'
Write-Host 'Test manuel : wsl -d krosmozdebian -u goodwater -- bash /var/www/KrosmozJdr/scripts/backup-scheduled.sh'
