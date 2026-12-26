param([ValidateSet('mail-start', 'mail-stop', 'mail-status')][string]$Action)

$ErrorActionPreference = 'Stop'
$directory = Join-Path (Split-Path -Parent $PSScriptRoot) '.local\mailpit'
$binary = Join-Path $directory 'mailpit.exe'
$ports = 1025, 8025

function Get-MailpitListeners {
    Get-NetTCPConnection -State Listen | Where-Object { $_.LocalPort -in $ports }
}

function Test-MailpitReady($Instance) {
    $listeners = @(Get-MailpitListeners)
    foreach ($port in $ports) {
        if (-not ($listeners | Where-Object {
            $_.LocalPort -eq $port -and $_.LocalAddress -eq '127.0.0.1' -and $_.OwningProcess -eq $Instance.Id
        })) { return $false }
    }
    try {
        $request = [Net.WebRequest]::Create('http://127.0.0.1:8025/readyz')
        $request.Proxy = $null
        $request.AllowAutoRedirect = $false
        $request.Timeout = 1500
        $response = $request.GetResponse()
        try { return $response.StatusCode -eq 200 } finally { $response.Close() }
    } catch { return $false }
}

if (-not (Test-Path -LiteralPath $binary -PathType Leaf)) {
    throw 'Install the verified Mailpit executable in .local\mailpit first.'
}
$instance = Get-Process -Name mailpit -ErrorAction SilentlyContinue |
    Where-Object { $_.Path -eq $binary } | Select-Object -First 1

if ($Action -eq 'mail-stop') {
    if ($instance) {
        Stop-Process -InputObject $instance
        if (-not $instance.WaitForExit(5000)) { throw 'Mailpit did not exit.' }
    }
    Write-Output 'iLink Mailpit stopped.'
    exit 0
}
if (-not $instance) {
    if ($Action -eq 'mail-status') {
        Write-Output 'iLink Mailpit stopped.'
        exit 1
    }
    if (Get-MailpitListeners) { throw 'Port 1025 or 8025 is in use. No process was stopped.' }
    # Do not inherit relay, forwarding or other Mailpit settings from the host.
    Get-ChildItem Env:MP_* | ForEach-Object {
        [Environment]::SetEnvironmentVariable($_.Name, $null, 'Process')
    }
    $options = @('--smtp', '127.0.0.1:1025', '--listen', '127.0.0.1:8025',
        '--database', 'inbox.db', '--disable-version-check', '--smtp-disable-rdns')
    $instance = Start-Process -FilePath $binary -WorkingDirectory $directory -WindowStyle Hidden -ArgumentList $options -PassThru
    Start-Sleep -Milliseconds 500
}
for ($attempt = 0; $attempt -lt 5; $attempt++) {
    if ($instance.HasExited) { throw 'Mailpit exited during startup.' }
    if (Test-MailpitReady $instance) {
        Write-Output "iLink Mailpit ready (PID $($instance.Id)). SMTP 127.0.0.1:1025 | UI http://127.0.0.1:8025"
        exit 0
    }
    Start-Sleep -Milliseconds 400
}
throw 'Mailpit is running but its local listeners or readiness check failed.'
