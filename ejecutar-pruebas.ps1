$ErrorActionPreference = 'Stop'
$repo = Split-Path -Parent $MyInvocation.MyCommand.Path
$driverPath = if ($env:CHROMEDRIVER_PATH) { $env:CHROMEDRIVER_PATH } else { 'C:\tools\chromedriver\chromedriver.exe' }
$driverProcess = $null
$phpunitExit = 1

try {
    if (-not (Test-Path -LiteralPath $driverPath)) {
        throw "No se encontró ChromeDriver en '$driverPath'. Configure CHROMEDRIVER_PATH."
    }
    $driverProcess = Start-Process -FilePath $driverPath -ArgumentList '--port=9515' -PassThru -WindowStyle Hidden
    $ready = $false
    for ($attempt = 0; $attempt -lt 40; $attempt++) {
        if ($driverProcess.HasExited) { throw 'ChromeDriver terminó antes de estar disponible.' }
        try {
            $null = Invoke-RestMethod -Uri 'http://127.0.0.1:9515/status' -TimeoutSec 2
            $ready = $true
            break
        } catch {
            Start-Sleep -Milliseconds 500
        }
    }
    if (-not $ready) { throw 'ChromeDriver no respondió en http://127.0.0.1:9515/status dentro de 20 segundos.' }

    Push-Location $repo
    try {
        New-Item -ItemType Directory -Path (Join-Path $repo 'reports') -Force | Out-Null
        & (Join-Path $repo 'vendor\bin\phpunit.bat') -c (Join-Path $repo 'phpunit.xml')
        $phpunitExit = $LASTEXITCODE
    } finally {
        Pop-Location
    }
} catch {
    [Console]::Error.WriteLine($_.Exception.Message)
    if ($phpunitExit -eq 0) { $phpunitExit = 1 }
} finally {
    if ($null -ne $driverProcess -and -not $driverProcess.HasExited) {
        Stop-Process -Id $driverProcess.Id -Force -ErrorAction SilentlyContinue
        Wait-Process -Id $driverProcess.Id -Timeout 10 -ErrorAction SilentlyContinue
    }
}
exit $phpunitExit

