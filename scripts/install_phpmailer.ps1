# Script para ayudar a instalar PHPMailer en el proyecto
# Opciones:
# 1) Si tienes Composer instalado: instala en vendor y el helper detectará vendor/autoload.php
#    En PowerShell ejecuta:
#      composer require phpmailer/phpmailer
# 2) Si no quieres usar Composer, puedes descargar y extraer en `libs/phpmailer`:
#    (esto descarga la versión estable y la extrae)

param()

Write-Host "Intentando instalar PHPMailer (modo asistido)"

if (Get-Command composer -ErrorAction SilentlyContinue) {
    Write-Host "Composer detectado. Ejecutando: composer require phpmailer/phpmailer"
    composer require phpmailer/phpmailer
    Write-Host "PHPMailer instalado en vendor/. El sistema lo detectará automáticamente."
    exit 0
}

Write-Host "Composer no detectado. Se descargará PHPMailer y se extraerá en libs/phpmailer"
$zipUrl = 'https://github.com/PHPMailer/PHPMailer/archive/refs/heads/master.zip'
$out = Join-Path $PSScriptRoot 'phpmailer.zip'
Write-Host "Descargando $zipUrl ..."
Invoke-WebRequest -Uri $zipUrl -OutFile $out
Write-Host "Extrayendo a libs/phpmailer ..."
Expand-Archive -LiteralPath $out -DestinationPath (Join-Path $PSScriptRoot '..\libs\phpmailer') -Force
Remove-Item $out
Write-Host "PHPMailer extraído en libs/phpmailer. Revisa que exista libs/phpmailer/src/PHPMailer.php"
Write-Host 'Listo. Si necesitas SMTP config, edita .\config.php y coloca valores en MAIL_HOST, MAIL_USER, MAIL_PASS, MAIL_PORT, MAIL_FROM'
