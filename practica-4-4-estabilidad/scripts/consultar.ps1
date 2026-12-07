param(
    [Parameter(Mandatory=$true)]
    [ValidatePattern('^[a-zA-Z0-9-]{1,28}$')]
    [string]$Fase,
    [ValidateSet('salud','balanceo')]
    [string]$Tipo = 'salud',
    [string]$BaseUrl = 'http://localhost:8044',
    [switch]$MostrarRespuestas
)

$ErrorActionPreference = 'Stop'
if (-not (Get-Command curl.exe -ErrorAction SilentlyContinue)) {
    throw 'No se encontro curl.exe.'
}
$raizPractica = Split-Path $PSScriptRoot -Parent
$lote = Get-Date -Format 'yyyyMMdd-HHmmss-fff'
$directorio = Join-Path $raizPractica "resultados\$Fase-$lote"
New-Item -ItemType Directory -Path $directorio -Force | Out-Null
$filas = @()
$rutas = if ($Tipo -eq 'salud') { @('health','ready') } else { @('health') }
$cantidad = if ($Tipo -eq 'salud') { 3 } else { 10 }

foreach ($ruta in $rutas) {
    for ($numero = 1; $numero -le $cantidad; $numero++) {
        $sufijo = [Guid]::NewGuid().ToString('N').Substring(0,8)
        $correlacion = "$Fase-$ruta-$numero-$sufijo"
        $prefijo = Join-Path $directorio "$ruta-$numero"
        $archivoCabeceras = "$prefijo.headers.txt"
        $archivoCuerpo = "$prefijo.body.json"
        $instante = [DateTimeOffset]::Now.ToString('o')

        # No se usa --fail: un HTTP 503 es un resultado medido, no un fallo del script.
        $ErrorActionPreference = 'Continue'
        $salida = & curl.exe --silent --show-error --connect-timeout 2 --max-time 8 `
            --dump-header $archivoCabeceras --output $archivoCuerpo `
            --write-out '%{http_code}|%{time_total}' `
            --header "X-Correlation-ID: $correlacion" `
            "$($BaseUrl.TrimEnd('/'))/api/$ruta" 2> "$prefijo.curl-error.txt"
        $codigoCurl = $LASTEXITCODE
        $ErrorActionPreference = 'Stop'

        $medicion = (($salida -join '').Trim()) -split '\|',2
        $http = if ($medicion.Count -ge 1 -and $medicion[0]) { $medicion[0] } else { '000' }
        $segundos = if ($medicion.Count -eq 2) { $medicion[1] } else { '' }
        $instancia = '-'
        if (Test-Path $archivoCuerpo) {
            try {
                $json = Get-Content $archivoCuerpo -Raw | ConvertFrom-Json
                if ($json.instance_id) { $instancia = [string]$json.instance_id }
            } catch { $instancia = 'sin-json' }
        }
        $idRecibido = ''
        if (Test-Path $archivoCabeceras) {
            foreach ($linea in Get-Content $archivoCabeceras) {
                if ($linea -match '^X-Correlation-ID:\s*(.+)$') { $idRecibido = $Matches[1].Trim() }
            }
        }
        $filas += [PSCustomObject][ordered]@{
            Instante = $instante
            Fase = $Fase
            N = $numero
            Ruta = "/api/$ruta"
            HTTP = $http
            Instancia = $instancia
            Segundos = $segundos
            Curl = $codigoCurl
            Correlacion = $correlacion
            CorrelacionRecibida = $idRecibido
            Coincide = ($idRecibido -eq $correlacion)
        }
        if ($MostrarRespuestas -and (Test-Path $archivoCuerpo)) {
            Write-Host "Peticion: $correlacion"
            Write-Host (Get-Content $archivoCuerpo -Raw)
        }
    }
}

$archivoCsv = Join-Path $directorio 'mediciones.csv'
$filas | Export-Csv -Path $archivoCsv -NoTypeInformation -Encoding UTF8
Write-Host "Fase: $Fase | Destino: $BaseUrl | Instante del lote: $lote"
$filas | Select-Object N,Ruta,HTTP,Instancia,Segundos,Curl,Correlacion | Format-Table -AutoSize
Write-Host "Mediciones, cabeceras y cuerpos conservados en: $directorio"
Write-Host 'Curl=0 indica transferencia completada; HTTP 503 sigue siendo indisponibilidad.'
Write-Host 'HTTP 000 indica que no se obtuvo respuesta HTTP. No debe presentarse como 503.'
if ($filas | Where-Object { -not $_.Coincide }) {
    Write-Warning 'Hay peticiones sin correlacion coincidente. Revise las cabeceras o los errores de transporte.'
}
