param(
    [string]$email = "test@example.com",
    [int]$port = 1025
)

# Script para desarrollo: arranca un servidor SMTP local (aiosmtpd) y ejecuta el script PHP de prueba
# Uso: .\start_dev_smtp_and_test.ps1 -email you@domain.com -port 1025

Write-Host "[smtp-dev] Comprobando Python..."
$py = Get-Command python -ErrorAction SilentlyContinue
if (-not $py) {
    Write-Error "No se encontró 'python' en PATH. Instala Python o agrega al PATH."; exit 1
}

Write-Host "[smtp-dev] Instalando 'aiosmtpd' si hace falta (usuario)..."
python -m pip install --user aiosmtpd | Write-Host

# Carpeta de logs
$logs = Join-Path $PSScriptRoot "..\logs"
if (-not (Test-Path $logs)) { New-Item -Path $logs -ItemType Directory | Out-Null }

$already = Test-NetConnection -ComputerName localhost -Port $port
if ($already.TcpTestSucceeded) {
    Write-Host "[smtp-dev] Ya hay un servidor escuchando en localhost:$port. No se iniciará uno nuevo."
    $proc = $null
} else {
    Write-Host "[smtp-dev] Iniciando aiosmtpd en localhost:$port (background)..."
}
$stdout = Join-Path $logs "aiosmtpd_stdout.log"
$stderr = Join-Path $logs "aiosmtpd_stderr.log"

# Construir argumentos como arreglo para Start-Process
$aiosmtpdArgs = @('-u','-m','aiosmtpd','-n','-l',"localhost:$port")
$proc = Start-Process -FilePath python -ArgumentList $aiosmtpdArgs -RedirectStandardOutput $stdout -RedirectStandardError $stderr -PassThru
Start-Sleep -Seconds 1

if ($proc -ne $null) {
    Start-Sleep -Seconds 1
    if (-not $proc.HasExited) {
        Write-Host "[smtp-dev] Servidor lanzado (PID: $($proc.Id)). Logs: $stdout"
    } else {
        Write-Host "[smtp-dev] El proceso aiosmtpd terminó al arrancar. Revisando logs..."
        Get-Content $stdout -Tail 50 -ErrorAction SilentlyContinue | ForEach-Object { Write-Host $_ }
        Get-Content $stderr -Tail 50 -ErrorAction SilentlyContinue | ForEach-Object { Write-Host $_ }
        exit 1
    }
} else {
    Write-Host "[smtp-dev] Usando servidor existente en localhost:$port"
}

Write-Host "[smtp-dev] Verificando escucha en localhost:$port..."
Test-NetConnection -ComputerName localhost -Port $port | Format-List | Write-Host

Write-Host "[smtp-dev] Ejecutando test PHP para enviar correo a: $email"
Set-Location (Join-Path $PSScriptRoot "..")
php .\scripts\send_test_email_cli.php $email 2>&1 | ForEach-Object { Write-Host $_ }

Write-Host "[smtp-dev] Test completado. Si quieres detener el servidor, ejecuta:`nStop-Process -Id $($proc.Id)"
Write-Host "[smtp-dev] Logs: $($stdout) (stdout), $($stderr) (stderr)"

exit 0
