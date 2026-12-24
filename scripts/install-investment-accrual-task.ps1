$ErrorActionPreference = 'Stop'

$taskName = 'NextGlobal-Investment-Daily-Earnings'
$projectPath = 'C:\LaravelProjects\nextglobal'
$batPath = Join-Path $projectPath 'scripts\accrue-investment-earnings.bat'

if (-not (Test-Path $batPath)) {
    throw "Missing scheduler script: $batPath"
}

$result = & schtasks.exe /Create /TN $taskName /TR $batPath /SC DAILY /ST 00:05 /RL LIMITED /F
$result

& schtasks.exe /Query /TN $taskName /V /FO LIST
