<#
.SYNOPSIS
  Hace que este equipo confíe en el certificado HTTPS interno de SGR.

.DESCRIPTION
  Importa sgr-ca.crt (generado en el servidor por scripts/generar-certificado-https.sh)
  en "Entidades de certificación raíz de confianza".

  - Sin parámetros: solo para el usuario actual (no requiere administrador; Windows
    muestra una confirmación).
  - Con -TodoElEquipo: para todos los usuarios del equipo (requiere administrador).

  Para muchos equipos es preferible que TI distribuya sgr-ca.crt por GPO o Intune
  (ver docs/app-instalable.md) en vez de ejecutar este script equipo por equipo.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File instalar-ca-sgr.ps1 -Ruta \\servidor\compartido\sgr-ca.crt
#>
param(
    [Parameter(Mandatory = $true)][string]$Ruta,
    [switch]$TodoElEquipo
)

$ErrorActionPreference = 'Stop'
if (-not (Test-Path $Ruta)) { throw "No se encontró el certificado: $Ruta" }

$cert = New-Object System.Security.Cryptography.X509Certificates.X509Certificate2 (Resolve-Path $Ruta).Path
if ($cert.Subject -notmatch 'CN=SGR CA interna') {
    throw "El archivo no es la CA interna de SGR (sujeto: $($cert.Subject)). No se importa."
}

$store = if ($TodoElEquipo) { 'Cert:\LocalMachine\Root' } else { 'Cert:\CurrentUser\Root' }
Import-Certificate -FilePath $Ruta -CertStoreLocation $store | Out-Null
Write-Host "CA de SGR instalada en $store (huella $($cert.Thumbprint), vence $($cert.NotAfter.ToString('yyyy-MM-dd')))." -ForegroundColor Green
Write-Host 'Cierre y vuelva a abrir Edge/Chrome antes de entrar a SGR por https.'
