$ErrorActionPreference = 'Stop'
$raizPractica = Split-Path $PSScriptRoot -Parent
$rutaEntorno = Join-Path $raizPractica '.env'
if (Test-Path $rutaEntorno) {
    throw 'Ya existe .env. Conserve sus valores; no regenere credenciales de un volumen existente.'
}
$generador = [System.Security.Cryptography.RandomNumberGenerator]::Create()
try {
    $bytesClave = New-Object byte[] 32
    $bytesPassword = New-Object byte[] 32
    $generador.GetBytes($bytesClave)
    $generador.GetBytes($bytesPassword)
    $clave = 'base64:' + [Convert]::ToBase64String($bytesClave)
    $password = -join ($bytesPassword | ForEach-Object { $_.ToString('x2') })
    $contenido = "APP_KEY=$clave`nDB_DATABASE=practica44`nDB_USERNAME=is803`nDB_PASSWORD=$password`n"
    [System.IO.File]::WriteAllText($rutaEntorno, $contenido, [System.Text.UTF8Encoding]::new($false))
} finally {
    $generador.Dispose()
}
Write-Host '.env local creado. Credenciales generadas sin mostrarlas en pantalla.'
