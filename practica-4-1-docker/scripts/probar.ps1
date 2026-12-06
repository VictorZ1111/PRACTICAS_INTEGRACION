$ErrorActionPreference = 'Stop'
$base = 'http://localhost:8020'
$correlaciones = @()

foreach ($asunto in @('Acceso al laboratorio', 'Revision de equipos')) {
    $body = @{ asunto = $asunto } | ConvertTo-Json
    $respuesta = Invoke-WebRequest -UseBasicParsing -Method Post -Uri "$base/api/solicitudes" `
        -ContentType 'application/json' -Headers @{ Accept = 'application/json' } -Body $body
    $datos = $respuesta.Content | ConvertFrom-Json
    Write-Host "HTTP $($respuesta.StatusCode) - Solicitud $($datos.data.id)"
    $correlaciones += $datos.data.correlation_id
    $traza = Invoke-RestMethod -Uri $datos.seguimiento_url -Headers @{ Accept = 'application/json' }
    if ($traza.auditoria.correlation_id -ne $datos.data.correlation_id -or
        $traza.notificacion.correlation_id -ne $datos.data.correlation_id) {
        throw 'No se encontraron ambas reacciones con la misma correlacion.'
    }
    $traza | ConvertTo-Json -Depth 6
}

Write-Host 'Registros de las dos solicitudes:'
Select-String -Path (Join-Path $PSScriptRoot '..\storage\logs\laravel.log') -SimpleMatch $correlaciones
